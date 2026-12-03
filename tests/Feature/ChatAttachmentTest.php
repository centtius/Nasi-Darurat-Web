<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageMessages;
use App\Models\SupportMessage;
use App\Models\User;
use App\Support\SupportInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatAttachmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'chat_media_test', 'database.connections.chat_media_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'firebase.enabled' => true, 'firebase.deliver_immediately' => false]);
        Storage::fake('local');
        foreach ([
            'CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, staff_role TEXT, app_role TEXT, account_status TEXT, deleted_at TEXT, updated_at TEXT)',
            'CREATE TABLE donor_applications (user_id INTEGER, status TEXT)',
            'CREATE TABLE support_messages (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, sender_id INTEGER, channel TEXT, body TEXT, client_id TEXT, read_at TEXT, created_at TEXT, updated_at TEXT, attachment_path TEXT, attachment_name TEXT, attachment_mime TEXT, attachment_size INTEGER, attachment_hash TEXT, UNIQUE(sender_id, client_id))',
            'CREATE TABLE firebase_deliveries (id TEXT PRIMARY KEY, user_id INTEGER, event_key TEXT, channel TEXT, notify INTEGER, attempts INTEGER, created_at TEXT, updated_at TEXT, UNIQUE(user_id,event_key))',
        ] as $sql) {
            DB::statement($sql);
        }
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'user@example.test', 'staff_role' => null, 'app_role' => 'recipient', 'account_status' => 'active'],
            ['id' => 2, 'email' => 'admin@example.test', 'staff_role' => 'super_admin', 'app_role' => 'recipient', 'account_status' => 'active'],
            ['id' => 3, 'email' => 'other@example.test', 'staff_role' => null, 'app_role' => 'recipient', 'account_status' => 'active'],
        ]);
        Sanctum::actingAs(User::findOrFail(1));
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('kamera.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j1WQAAAAASUVORK5CYII='));
    }

    public function test_photo_only_upload_is_private_and_retry_does_not_duplicate_or_emit_another_push(): void
    {
        $id = (string) Str::uuid();
        $photo = $this->photo();
        $response = $this->post('/api/support-chat/recipient', ['attachment' => $photo, 'client_id' => $id], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.attachment.name', 'kamera.png')
            ->assertJsonPath('data.attachment.mime', 'image/png');
        $message = SupportMessage::firstOrFail();
        Storage::disk('local')->assertExists($message->attachment_path);
        $this->assertStringStartsWith('support-attachments/', $message->attachment_path);
        $this->assertArrayNotHasKey('attachment_path', $response->json('data'));
        $this->post('/api/support-chat/recipient', ['attachment' => $photo, 'client_id' => $id], ['Accept' => 'application/json'])->assertCreated();
        $this->assertDatabaseCount('support_messages', 1);
        $this->assertDatabaseCount('firebase_deliveries', 2);
        $this->assertCount(1, Storage::disk('local')->allFiles('support-attachments'));
        $this->get($response->json('data.attachment.url'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/chat-lampiran/'.$message->id)->assertForbidden();
        $this->get($response->json('data.attachment.url').'&tampered=1')->assertForbidden();
        $this->travel(11)->minutes();
        $this->get($response->json('data.attachment.url'))->assertForbidden();
        $this->travelBack();
    }

    public function test_admin_can_send_document_and_user_receives_it_with_caption(): void
    {
        app(SupportInbox::class)->send(User::findOrFail(1), 1, 'recipient', 'Halo admin');
        $this->actingAs(User::findOrFail(2), 'web');
        $page = new ManageMessages;
        $page->owner = 1;
        $page->draft = 'Laporan untukmu';
        $page->photo = UploadedFile::fake()->createWithContent('laporan.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $page->sendPhoto();
        $this->assertNull($page->photo);
        Sanctum::actingAs(User::findOrFail(1));
        $response = $this->getJson('/api/support-chat/recipient')->assertOk()
            ->assertJsonPath('data.1.content', 'Laporan untukmu')
            ->assertJsonPath('data.1.attachment.name', 'laporan.pdf')
            ->assertJsonPath('data.1.sender_role', 'admin');
        $this->get($response->json('data.1.attachment.url'))->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=laporan.pdf');
        $this->assertDatabaseHas('firebase_deliveries', ['user_id' => 1, 'event_key' => 'support:2', 'notify' => 1]);
    }

    public function test_unsupported_or_oversized_files_are_rejected_without_storing_a_message(): void
    {
        foreach ([UploadedFile::fake()->createWithContent('script.html', '<html>unsafe</html>'),
            UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')] as $file) {
            $this->post('/api/support-chat/recipient', ['attachment' => $file], ['Accept' => 'application/json'])->assertUnprocessable();
        }
        $this->assertDatabaseCount('support_messages', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles('support-attachments'));
    }

    public function test_donor_access_and_other_accounts_are_still_protected(): void
    {
        $photo = $this->photo();
        $this->post('/api/support-chat/donor', ['attachment' => $photo], ['Accept' => 'application/json'])->assertForbidden();
        DB::table('donor_applications')->insert(['user_id' => 1, 'status' => 'approved']);
        $owner = User::findOrFail(1);
        $owner->forceFill(['app_role' => 'donor'])->save();
        Sanctum::actingAs($owner);
        $this->post('/api/support-chat/donor', ['attachment' => $photo], ['Accept' => 'application/json'])->assertCreated();
        Sanctum::actingAs(User::findOrFail(3));
        $this->getJson('/api/support-chat/donor')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/support-inbox/1/donor')->assertForbidden();
        $this->post('/api/support-inbox/1/donor', ['attachment' => $photo], ['Accept' => 'application/json'])->assertForbidden();
    }

    public function test_attachment_migration_keeps_existing_messages(): void
    {
        Schema::drop('support_messages');
        DB::statement('CREATE TABLE support_messages (id INTEGER PRIMARY KEY, body TEXT)');
        DB::table('support_messages')->insert(['id' => 9, 'body' => 'Riwayat lama']);
        $migration = require database_path('migrations/2026_12_03_000001_add_attachments_to_support_messages.php');
        $migration->up();
        $this->assertTrue(Schema::hasColumns('support_messages', ['attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size', 'attachment_hash']));
        $this->assertDatabaseHas('support_messages', ['id' => 9, 'body' => 'Riwayat lama', 'attachment_path' => null]);
        $migration->down();
        $this->assertDatabaseHas('support_messages', ['id' => 9, 'body' => 'Riwayat lama']);
    }

    public function test_plain_text_still_works_and_empty_message_is_rejected(): void
    {
        $this->postJson('/api/support-chat/recipient', ['body' => 'Teks biasa'])->assertCreated()->assertJsonPath('data.attachment', null);
        $this->postJson('/api/support-chat/recipient', ['body' => ''])->assertUnprocessable();
        $this->assertDatabaseCount('support_messages', 1);
    }
}
