<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'settings_test', 'database.connections.settings_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge('settings_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('staff_role')->nullable();
            $table->string('app_role')->default('recipient');
            $table->string('account_status')->default('active');
            $table->timestamp('deleted_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('profiles', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('full_name');
            $table->string('phone');
            $table->timestamps();
        });
        Schema::create('admin_notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->boolean('new_donor_application')->default(true);
            $table->boolean('incoming_donation')->default(true);
            $table->boolean('assistance_request')->default(true);
            $table->boolean('aid_distribution')->default(true);
            $table->boolean('incoming_message')->default(true);
            $table->timestamps();
        });
        (require database_path('migrations/2026_10_11_000006_create_assistance_policy_table.php'))->up();
        DB::table('assistance_policy')->insert([
            'id' => 1,
            'monthly_request_limit' => 3,
            'max_request_cost' => 30000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        (require database_path('migrations/2026_12_15_000001_add_sembako_limits_to_assistance_policy.php'))->up();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function admin(): User
    {
        $user = User::query()->create(['email' => 'admin@example.test', 'password' => 'password-lama']);
        $user->forceFill(['staff_role' => 'super_admin', 'account_status' => 'active'])->save();
        $user->profile()->create(['full_name' => 'Admin Darurat', 'phone' => '+62 812-3456-7890']);

        return $user;
    }

    public function test_super_admin_can_open_and_update_profile(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->get(Settings::getUrl())->assertOk();

        Livewire::test(Settings::class)
            ->assertSee('Profil Super Admin')
            ->assertSee('Admin Darurat')
            ->call('startProfileEdit')
            ->set('name', 'Admin Utama')
            ->set('email', 'utama@example.test')
            ->set('phone', '+62 811-1111-2222')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertSet('editingProfile', false);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'email' => 'utama@example.test']);
        $this->assertDatabaseHas('profiles', ['user_id' => $admin->id, 'full_name' => 'Admin Utama', 'phone' => '+62 811-1111-2222']);
    }

    public function test_password_requires_the_current_password_and_is_hashed(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(Settings::class)
            ->set('currentPassword', 'salah')
            ->set('newPassword', 'password-baru')
            ->set('newPasswordConfirmation', 'password-baru')
            ->call('changePassword')
            ->assertHasErrors(['currentPassword']);

        $this->assertTrue(Hash::check('password-lama', $admin->fresh()->password));

        Livewire::test(Settings::class)
            ->set('currentPassword', 'password-lama')
            ->set('newPassword', 'password-baru')
            ->set('newPasswordConfirmation', 'password-baru')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('password-baru', $admin->fresh()->password));
        $this->assertNotSame('password-baru', $admin->fresh()->password);
    }

    public function test_notification_preferences_are_persistent(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(Settings::class)
            ->assertSee('Tinjauan batas kuota')->assertSee('Pesan masuk')
            ->assertDontSee('Pengajuan donatur baru')->assertDontSee('Donasi masuk')->assertDontSee('Penyaluran bantuan')
            ->set('assistanceRequest', false)
            ->set('incomingMessage', false)
            ->call('savePreferences');

        $this->assertDatabaseHas('admin_notification_preferences', [
            'user_id' => $admin->id,
            'new_donor_application' => true,
            'incoming_donation' => true,
            'assistance_request' => false,
            'aid_distribution' => true,
            'incoming_message' => false,
        ]);

        Livewire::test(Settings::class)
            ->assertSet('assistanceRequest', false)
            ->assertSet('incomingMessage', false);
    }

    public function test_super_admin_can_update_the_shared_assistance_policy(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test(Settings::class)
            ->assertSet('monthlyRequestLimit', 3)
            ->assertSet('sembakoMonthlyRequestLimit', 2)
            ->assertSet('sembakoMaxRequestCost', '100000.00')
            ->set('sembakoMonthlyRequestLimit', 1)
            ->set('sembakoMaxRequestCost', '80000.00')
            ->set('monthlyRequestLimit', 4)
            ->set('maxRequestCost', '45000.00')
            ->call('saveAssistancePolicy')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('assistance_policy', [
            'id' => 1,
            'monthly_request_limit' => 4,
            'max_request_cost' => '45000.00',
            'sembako_monthly_request_limit' => 1,
            'sembako_max_request_cost' => '80000.00',
            'updated_by' => $admin->id,
        ]);
    }

    public function test_profile_cancel_does_not_save_and_invalid_policy_is_rejected(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        Livewire::test(Settings::class)->call('startProfileEdit')->set('name', 'Tidak disimpan')
            ->call('cancelProfileEdit')->assertSet('editingProfile', false)->assertSet('name', 'Admin Darurat');
        Livewire::test(Settings::class)->set('monthlyRequestLimit', 0)->set('maxRequestCost', '-1')
            ->set('sembakoMonthlyRequestLimit', 0)->set('sembakoMaxRequestCost', '-1')
            ->call('saveAssistancePolicy')->assertHasErrors(['monthlyRequestLimit', 'maxRequestCost', 'sembakoMonthlyRequestLimit', 'sembakoMaxRequestCost']);
        $this->assertDatabaseHas('assistance_policy', ['id' => 1, 'monthly_request_limit' => 3, 'max_request_cost' => 30000]);
    }
    public function test_non_super_admin_cannot_access_settings(): void
    {
        $recipient = User::query()->create(['email' => 'recipient@example.test', 'password' => 'password-lama']);
        $recipient->profile()->create(['full_name' => 'Penerima', 'phone' => '0800000000']);
        $this->actingAs($recipient);

        Livewire::test(Settings::class)->assertForbidden();
    }
}
