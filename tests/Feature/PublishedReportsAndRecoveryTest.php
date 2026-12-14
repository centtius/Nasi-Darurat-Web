<?php

namespace Tests\Feature;

use App\Filament\Pages\Reports;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublishedReportsAndRecoveryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_publishes_aggregate_snapshot_for_active_donors(): void
    {
        $admin = User::factory()->create(['staff_role' => 'super_admin']);
        $donor = User::factory()->create(['app_role' => 'donor']);
        DB::table('donor_applications')->insert(['user_id' => $donor->id, 'status' => 'approved',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin, 'web');
        $page = new Reports();
        $page->from = '2026-01-01';
        $page->until = '2026-01-31';
        $page->publishToDonors();
        $page->until = '2026-02-01';
        $page->publishToDonors();
        Sanctum::actingAs($donor);
        $this->getJson('/api/published-reports?latest=1')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.period.until', $page->until);
        $this->getJson('/api/published-reports')->assertOk()->assertJsonPath('data.0.period.from', $page->from)
            ->assertJsonStructure(['data' => [['summary' => ['income', 'expense', 'total_expense'], 'trend']]])
            ->assertJsonMissingPath('data.0.needs')->assertJsonMissingPath('data.0.statuses')
            ->assertJsonMissingPath('data.0.cost_items');
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/published-reports')->assertForbidden();
    }

    public function test_mobile_password_reset_requires_a_valid_token_and_revokes_old_mobile_sessions(): void
    {
        $user = User::factory()->create();
        $user->createToken('device');
        $email = $user->email;
        Mail::fake();
        $this->postJson('/api/auth/forgot-password', compact('email'))->assertOk();
        $token = Password::createToken($user);
        $password = 'new-synthetic-password';
        $payload = compact('email','password') + ['password_confirmation' => $password];
        $this->post('/akun/pulihkan', $payload + ['token' => 'invalid'])->assertSessionHasErrors('email');
        $this->post('/akun/pulihkan', $payload + ['token' => $token])->assertRedirect('/akun/pulihkan');
        $this->assertTrue(Hash::check($password, $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->post('/akun/pulihkan', $payload + ['token' => $token])->assertSessionHasErrors('email');
    }
}
