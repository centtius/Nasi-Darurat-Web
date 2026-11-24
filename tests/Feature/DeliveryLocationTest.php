<?php

namespace Tests\Feature;

use App\Models\DonorApplication;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryLocationTest extends TestCase
{
    use DatabaseTransactions;

    private function recipient(): User
    {
        return User::factory()->create(['app_role' => 'recipient', 'staff_role' => null, 'account_status' => 'active'])->refresh();
    }

    private function payload(): array
    {
        return ['assistance_type' => 'staples', 'aid_category' => 'staples',
            'need_description' => 'Beras sintetis', 'reason' => 'Uji pengiriman',
            'recipient_name' => 'Akun Sintetis', 'contact_phone' => '0800000000',
            'fulfillment_method' => 'ranger', 'delivery_address' => 'Alamat sintetis pengujian'];
    }

    public function test_point_is_persisted_and_returned_only_in_the_owners_requests(): void
    {
        $owner = $this->recipient();
        Sanctum::actingAs($owner);
        $id = $this->postJson('/api/assistance-requests', $this->payload() + ['latitude' => -7, 'longitude' => 110])
            ->assertCreated()->json('id');
        $this->assertDatabaseHas('assistance_requests', ['id' => $id, 'user_id' => $owner->id, 'latitude' => -7, 'longitude' => 110]);
        $data = $this->getJson('/api/assistance-requests')->assertOk()->json('data');
        $saved = collect($data)->firstWhere('id', $id);
        $this->assertSame(-7.0, (float) $saved['latitude']);
        $this->assertSame(110.0, (float) $saved['longitude']);
        Sanctum::actingAs($this->recipient());
        $this->getJson('/api/assistance-requests/'.$id)->assertForbidden();
        $this->getJson('/api/assistance-requests')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_manual_address_works_without_coordinates(): void
    {
        Sanctum::actingAs($this->recipient());
        $id = $this->postJson('/api/assistance-requests', $this->payload())->assertCreated()->json('id');
        $this->assertDatabaseHas('assistance_requests', ['id' => $id, 'latitude' => null, 'longitude' => null]);
    }

    public function test_incomplete_or_out_of_range_coordinates_are_rejected(): void
    {
        Sanctum::actingAs($this->recipient());
        foreach ([['latitude' => -7], ['longitude' => 110], ['latitude' => 91, 'longitude' => 110], ['latitude' => -7, 'longitude' => 181]] as $point) {
            $this->postJson('/api/assistance-requests', $this->payload() + $point)->assertUnprocessable();
        }
    }

    public function test_donor_applications_table_with_pending_record_renders_with_intl(): void
    {
        $this->assertTrue(extension_loaded('intl'), 'Jalankan PHP dengan extension intl agar pagination Filament bekerja.');
        $owner = $this->recipient();
        Profile::create(['user_id' => $owner->id, 'full_name' => 'Pendaftar Sintetis Intl', 'phone' => '0800000000']);
        DonorApplication::forceCreate(['user_id' => $owner->id, 'status' => 'pending', 'submitted_at' => now()]);
        $admin = User::factory()->create(['staff_role' => 'super_admin', 'account_status' => 'active'])->refresh();
        $this->actingAs($admin, 'web')->get('/admin/donor-applications')->assertOk()->assertSee('Pendaftar Sintetis Intl')->assertSee('Tinjau');
    }
}
