<?php

namespace Tests\Feature;

use App\Models\DonorApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppRoleSwitchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_approved_donor_switches_both_ways_and_recipient_can_submit_assistance(): void
    {
        $user = User::factory()->create(['staff_role' => null, 'app_role' => 'donor', 'account_status' => 'active'])->refresh();
        $admin = User::factory()->create(['staff_role' => 'super_admin', 'account_status' => 'active'])->refresh();
        $application = DonorApplication::forceCreate(['user_id' => $user->id, 'status' => 'approved', 'submitted_at' => now(), 'reviewed_at' => now(), 'reviewed_by' => $admin->id]);
        $payload = ['assistance_type' => 'staples', 'aid_category' => 'staples', 'need_description' => 'Beras sintetis', 'reason' => 'Uji peran', 'recipient_name' => 'Akun Sintetis', 'contact_phone' => '0800000000', 'fulfillment_method' => 'ranger', 'delivery_address' => 'Alamat sintetis pengujian'];
        Sanctum::actingAs($user);
        $this->postJson('/api/assistance-requests', $payload)->assertForbidden()->assertJsonPath('message', 'Fitur ini hanya tersedia untuk role Penerima.');

        foreach (['recipient', 'donor', 'recipient'] as $role) {
            Sanctum::actingAs($user->fresh());
            $this->postJson('/api/role', ['app_role' => $role])->assertOk()->assertJsonPath('app_role', $role);
            $this->assertDatabaseHas('users', ['id' => $user->id, 'app_role' => $role]);
            Sanctum::actingAs($user->fresh());
            $this->getJson('/api/me')->assertOk()->assertJsonPath('app_role', $role)->assertJsonPath('donor_enabled', $role === 'donor')->assertJsonPath('donor_application.status', 'approved');
        }
        $this->postJson('/api/assistance-requests', $payload)->assertCreated();
        $this->assertDatabaseHas('donor_applications', ['id' => $application->id, 'status' => 'approved']);
    }

    public function test_recipient_without_approval_cannot_enable_donor_role(): void
    {
        $user = User::factory()->create(['staff_role' => null, 'app_role' => 'recipient', 'account_status' => 'active'])->refresh();
        Sanctum::actingAs($user);
        $this->postJson('/api/role', ['app_role' => 'donor'])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'app_role' => 'recipient']);
    }
}
