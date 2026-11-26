<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MergedApiCompatibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_old_and_new_auth_paths_return_the_same_account(): void
    {
        $user = User::factory()->create(['password' => 'test-password']);
        foreach (['/api/login', '/api/auth/login'] as $path) {
            $token = $this->postJson($path, ['email' => $user->email, 'password' => 'test-password'])
                ->assertOk()->assertJsonPath('user.id', $user->id)->json('token');
            foreach (['/api/me', '/api/auth/me'] as $me) {
                $this->withToken($token)->getJson($me)->assertOk()->assertJsonPath('id', $user->id);
            }
        }
        $this->getJson('/api/health')->assertOk()->assertExactJson(['application' => 'Nasi Darurat', 'status' => 'ok']);
    }

    public function test_new_registration_path_retains_required_address_validation(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['address', 'ktp', 'nik', 'email']);
    }

    private function requestFor(User $user, string $description): int
    {
        Sanctum::actingAs($user);
        return $this->postJson('/api/assistance-requests', [
            'assistance_type' => 'money', 'need_description' => $description, 'reason' => 'Kebutuhan makan uji',
            'recipient_name' => 'Penerima Uji', 'contact_phone' => '08000000',
            'fulfillment_method' => 'transfer', 'requested_amount' => 30000,
            'recipient_payment_channel' => 'bank_transfer', 'recipient_payment_provider' => 'Bank Uji',
            'recipient_account_number' => '0000000000', 'recipient_account_name' => 'Penerima Uji',
        ])->assertCreated()->json('id');
    }

    public function test_recipient_can_only_list_own_requests_and_cannot_read_other_chat(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $own = $this->requestFor($owner, 'Pengajuan pribadi pemilik');
        $foreign = $this->requestFor($other, 'Pengajuan pribadi lain');
        Sanctum::actingAs($owner);
        $this->getJson('/api/assistance-requests')->assertOk()
            ->assertJsonFragment(['id' => $own])->assertJsonMissing(['id' => $foreign]);
        $this->getJson('/api/assistance-requests/'.$foreign)->assertForbidden();
        $this->getJson('/api/assistance-requests/'.$foreign.'/messages')->assertNotFound();
        $this->postJson('/api/assistance-requests/'.$foreign.'/messages', ['body' => 'Tidak boleh'])->assertNotFound();
        $this->postJson('/api/assistance-requests/'.$own.'/reviews', ['decision' => 'approved', 'approved_budget' => 30000])->assertNotFound();
    }

    public function test_only_the_recipient_can_exchange_chat_for_a_request(): void
    {
        $owner = User::factory()->create();
        $id = $this->requestFor($owner, 'Permintaan untuk uji percakapan');
        $this->postJson('/api/assistance-requests/'.$id.'/messages', ['body' => 'Pesan pemilik'])
            ->assertCreated()->assertJsonPath('data.is_mine', true);
        $otherRecipient = User::factory()->create();
        Sanctum::actingAs($otherRecipient);
        $this->postJson('/api/assistance-requests/'.$id.'/messages', ['body' => 'Pesan bukan milik'])
            ->assertNotFound();
        Sanctum::actingAs($owner);
        $this->getJson('/api/assistance-requests/'.$id.'/messages')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_private_new_endpoints_require_authentication(): void
    {
        foreach (['profile', 'identity-document', 'payment-destinations', 'assistance-requests', 'donations', 'donations/summary'] as $path) {
            $this->getJson('/api/'.$path)->assertUnauthorized();
        }
    }

    public function test_payment_destinations_endpoint_has_its_required_model(): void
    {
        $recipient = User::factory()->create();
        Sanctum::actingAs($recipient);
        $this->getJson('/api/payment-destinations')->assertForbidden();

        $admin = User::factory()->create(['staff_role' => 'super_admin']);
        DB::table('donor_applications')->insert([
            'user_id' => $recipient->id,
            'status' => 'approved',
            'submitted_at' => now(),
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $recipient->forceFill(['app_role' => 'donor'])->save();
        Sanctum::actingAs($recipient);
        $this->getJson('/api/payment-destinations')->assertOk()->assertJsonStructure(['data']);
    }
}
