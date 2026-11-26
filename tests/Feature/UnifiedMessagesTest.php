<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageMessages;
use App\Models\User;
use App\Support\SupportInbox;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class UnifiedMessagesTest extends TestCase
{
    use DatabaseTransactions;

    private function requestChat(User $owner): int
    {
        Sanctum::actingAs($owner);
        $id = $this->postJson('/api/assistance-requests', [
            'assistance_type' => 'money', 'need_description' => 'Bantuan makan uji kotak masuk',
            'reason' => 'Kebutuhan makan uji', 'recipient_name' => 'Penerima Pengajuan Uji', 'contact_phone' => '08000000',
            'fulfillment_method' => 'transfer', 'requested_amount' => 30000,
            'recipient_payment_channel' => 'bank_transfer', 'recipient_payment_provider' => 'Bank Uji',
            'recipient_account_number' => '0000000000', 'recipient_account_name' => 'Penerima Uji',
        ])->assertCreated()->json('id');
        $this->postJson('/api/assistance-requests/'.$id.'/messages', ['body' => 'Riwayat pengajuan dari aplikasi'])->assertCreated();
        return $id;
    }

    public function test_one_inbox_lists_both_conversations_and_replies_to_the_selected_destination(): void
    {
        $owner = User::factory()->create(['email' => 'akun-penerima-unified@example.test']);
        $request = $this->requestChat($owner);
        app(SupportInbox::class)->send($owner, $owner->id, 'recipient', 'Pertanyaan akun dari aplikasi');
        $admin = User::factory()->create(['staff_role' => 'super_admin']);
        $this->actingAs($admin);
        $supportCount = DB::table('support_messages')->count();
        $requestCount = DB::table('chat_messages')->count();
        Livewire::test(ManageMessages::class)
            ->assertSee('Pertanyaan akun dari aplikasi')->assertSee('Riwayat pengajuan dari aplikasi')
            ->assertDontSee('Pesan Aplikasi')
            ->call('selectConversation', $owner->id, 'recipient')->assertSet('thread', null)
            ->set('draft', 'Balasan ke chat akun')->call('send')->assertHasNoErrors()
            ->assertSee('Balasan ke chat akun')->set('draft', 'Draft yang tidak boleh salah tujuan')
            ->call('selectThread', $request)->assertSet('owner', null)->assertSet('draft', '')
            ->set('draft', 'Balasan ke pengajuan')->call('send')->assertHasNoErrors()
            ->assertSee('Balasan ke pengajuan');
        $this->assertSame($supportCount + 1, DB::table('support_messages')->count());
        $this->assertSame($requestCount + 1, DB::table('chat_messages')->count());
        $this->assertDatabaseHas('support_messages', ['user_id' => $owner->id, 'body' => 'Balasan ke chat akun']);
        $this->assertDatabaseHas('chat_messages', ['request_id' => $request, 'body' => 'Balasan ke pengajuan']);
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->actingAs($admin, 'web')->get('/admin/pesan')->assertOk()->assertDontSee('Pesan Aplikasi');
    }

    public function test_donor_and_recipient_messages_share_the_inbox_but_keep_their_own_destinations(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['staff_role' => 'super_admin']);
        DB::table('donor_applications')->insert(['user_id' => $owner->id, 'status' => 'approved', 'submitted_at' => now(), 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $inbox = app(SupportInbox::class);
        $inbox->send($owner, $owner->id, 'recipient', 'Pertanyaan kebutuhan');
        $owner->forceFill(['app_role' => 'donor'])->save();
        $inbox->send($owner, $owner->id, 'donor', 'Pertanyaan donasi');
        $this->actingAs($admin);
        Livewire::test(ManageMessages::class)->assertSee('Pertanyaan kebutuhan')->assertSee('Pertanyaan donasi')
            ->call('selectConversation', $owner->id, 'donor')->set('draft', 'Balasan donasi saja')->call('send')
            ->call('selectConversation', $owner->id, 'recipient')->assertHasNoErrors();
        Sanctum::actingAs($owner);
        $this->getJson('/api/support-chat/donor')->assertJsonFragment(['content' => 'Balasan donasi saja']);
        $this->getJson('/api/support-chat/recipient')->assertJsonMissing(['content' => 'Balasan donasi saja']);
    }

    public function test_legacy_url_redirects_to_the_single_inbox_and_keeps_selection(): void
    {
        $this->actingAs(User::factory()->create(['staff_role' => 'super_admin']));
        $response = $this->get('/admin/pesan-aplikasi?owner=17&channel=donor')->assertRedirect();
        $this->assertSame('/admin/pesan', parse_url($response->headers->get('Location'), PHP_URL_PATH));
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame(['owner' => '17', 'channel' => 'donor'], $query);
    }

    public function test_existing_request_photo_and_location_stay_on_their_request(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $request = $this->requestChat($owner);
        $this->actingAs(User::factory()->create(['staff_role' => 'super_admin']));
        $photo = UploadedFile::fake()->createWithContent('chat.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII='));
        Livewire::test(ManageMessages::class)->call('selectThread', $request)->call('sendLocation', -7.0, 110.0)
            ->set('photo', $photo)->call('sendPhoto')->assertHasNoErrors();
        $this->assertDatabaseHas('chat_messages', ['request_id' => $request, 'latitude' => -7.0, 'longitude' => 110.0]);
        $path = DB::table('chat_messages')->where('request_id', $request)->whereNotNull('attachment_path')->value('attachment_path');
        Storage::disk('public')->assertExists($path);
    }

    public function test_login_still_uses_custom_page_and_only_one_message_menu_is_registered(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Selamat datang,')->assertSee('Email Super Admin')->assertSee('Masuk ke Dashboard');
        $this->get('/web-admin/login')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['staff_role' => 'super_admin']));
        $html = $this->get('/admin/pesan')->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('~href="[^"]*/admin/pesan"~', $html));
        $this->assertStringNotContainsString('Pesan Aplikasi', $html);
    }

    public function test_teammates_manual_and_artisan_practice_pages_remain_available(): void
    {
        $this->get('/dummy-manual')->assertOk()->assertSee('Ini adalah controller dummy yang dibuat secara manual.');
        $this->get('/dummy-artisan')->assertOk()->assertSee('Ini adalah controller dummy menggunakan Artisan.');
    }
}
