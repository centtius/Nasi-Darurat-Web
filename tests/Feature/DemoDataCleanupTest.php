<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoDataCleanup;
use App\Support\SupportInbox;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoDataCleanupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cleanup_requires_both_seed_markers_preserves_staff_real_data_and_is_idempotent(): void
    {
        $staff = User::factory()->create(['staff_role' => 'super_admin', 'email' => 'staff-preserved@penerima.test']);
        $real = User::factory()->create(['email' => 'real-preserved@penerima.test']);
        $seed = User::factory()->create(['email' => 'confirmed-demo@penerima.test']);
        foreach ([$staff, $real, $seed] as $user) {
            DB::table('profiles')->insert(['user_id' => $user->id, 'full_name' => 'Pengujian', 'phone' => '0800000000', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('identity_documents')->insert(['user_id' => $user->id, 'ktp_path' => $user->is($real) ? 'identity-documents/real-upload.jpg' : 'ktp/seed/'.$user->id.'.jpg', 'uploaded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
        $staffHash = $staff->password;
        $inbox = app(SupportInbox::class);
        $inbox->send($seed, $seed->id, 'recipient', 'Contoh pesan');
        $inbox->send($staff, $seed->id, 'recipient', 'Balasan untuk akun contoh');
        $kept = $inbox->send($real, $real->id, 'recipient', 'Contoh pesan');
        $realToken = $real->createToken('preserved')->accessToken;
        $seedToken = $seed->createToken('removed')->accessToken;
        $staffCount = DB::table('users')->whereNotNull('staff_role')->count();
        $cleanup = app(DemoDataCleanup::class);
        $plan = $cleanup->execute();
        $this->assertFalse($plan['applied']);
        $this->assertContains($seed->id, $plan['ids']['users']);
        $this->assertNotContains($staff->id, $plan['ids']['users']);
        $this->assertNotContains($real->id, $plan['ids']['users']);
        $this->assertDatabaseHas('users', ['id' => $seed->id]);
        $cleanup->execute(true);
        $this->assertDatabaseMissing('users', ['id' => $seed->id]);
        $this->assertDatabaseMissing('support_messages', ['user_id' => $seed->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $seedToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $realToken->id]);
        $this->assertDatabaseHas('support_messages', ['id' => $kept->id, 'body' => 'Contoh pesan']);
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'password' => $staffHash]);
        $this->assertSame($staffCount, DB::table('users')->whereNotNull('staff_role')->count());
        $this->assertSame([], $cleanup->execute(true)['counts']);
    }
}
