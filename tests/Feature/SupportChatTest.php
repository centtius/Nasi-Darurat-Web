<?php

namespace Tests\Feature;

use App\Filament\Pages\SupportMessages;
use App\Models\SupportMessage;
use App\Models\User;
use App\Support\SupportInbox;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class SupportChatTest extends TestCase
{
    use DatabaseTransactions;

    public function test_chat_and_notifications_require_a_session(): void
    {
        foreach (['support-chat/recipient', 'support-inbox', 'notifications?channel=recipient'] as $path) {
            $this->getJson('/api/'.$path)->assertUnauthorized();
        }
        $this->postJson('/api/support-chat/recipient', ['body' => 'Hi'])->assertUnauthorized();
    }

    public function test_mobile_to_web_reply_to_mobile_notification_and_read_receipt(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $id = $this->postJson('/api/support-chat/recipient', ['body' => 'Pertanyaan pemilik'])
            ->assertCreated()->assertJsonPath('data.sender_role', 'user')->json('data.id');
        $admin = User::factory()->create(['staff_role' => 'super_admin']);
        $this->actingAs($admin);
        Livewire::test(SupportMessages::class)->call('selectConversation', $owner->id, 'recipient')
            ->assertSee('Pertanyaan pemilik')->set('draft', 'Balasan web untuk pemilik')
            ->call('send')->assertHasNoErrors()->assertSee('Balasan web untuk pemilik');
        $this->assertNotNull(SupportMessage::findOrFail($id)->read_at);
        Sanctum::actingAs($owner);
        $reply = $this->getJson('/api/support-chat/recipient')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.sender_role', 'admin')->json('data.1.id');
        $this->getJson('/api/notifications?channel=recipient')->assertOk()
            ->assertJsonPath('unread_count', 1)->assertJsonPath('data.0.body', 'Balasan web untuk pemilik');
        $this->postJson('/api/support-chat/recipient/read', ['ids' => [$reply]])->assertOk();
        $this->getJson('/api/notifications?channel=recipient')->assertJsonPath('unread_count', 0)->assertJsonPath('data.0.read', true);
        $this->getJson('/api/notifications?channel=donor')->assertJsonCount(0, 'data');
    }

    public function test_other_accounts_cannot_read_send_or_mark_foreign_messages(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $staff = User::factory()->create(['staff_role' => 'operator']);
        $inbox = app(SupportInbox::class);
        $inbox->send($owner, $owner->id, 'recipient', 'Pribadi pemilik');
        $reply = $inbox->send($staff, $owner->id, 'recipient', 'Rahasia balasan');
        Sanctum::actingAs($other);
        $this->getJson('/api/support-chat/recipient?user_id='.$owner->id)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/notifications?channel=recipient')->assertJsonCount(0, 'data');
        $this->getJson('/api/support-inbox')->assertForbidden();
        $this->getJson('/api/support-inbox/'.$owner->id.'/recipient')->assertForbidden();
        $this->postJson('/api/support-inbox/'.$owner->id.'/recipient', ['body' => 'Intrusi'])->assertForbidden();
        $this->postJson('/api/support-inbox/'.$owner->id.'/recipient/read', ['ids' => [$reply->id]])->assertForbidden();
        $this->postJson('/api/support-chat/recipient/read', ['ids' => [$reply->id]])->assertOk();
        $this->assertNull($reply->fresh()->read_at);
        $this->postJson('/api/support-chat/recipient', ['body' => 'Milik akun lain sendiri', 'user_id' => $owner->id, 'sender_id' => $staff->id])
            ->assertCreated()->assertJsonPath('data.sender_id', (string) $other->id)->assertJsonPath('data.sender_role', 'user');
    }

    public function test_donor_access_and_channel_separation_and_operator_reply(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $this->postJson('/api/support-chat/donor', ['body' => 'Donatur belum disetujui'])->assertForbidden();
        $operator = User::factory()->create(['staff_role' => 'operator']);
        DB::table('donor_applications')->insert(['user_id' => $owner->id, 'status' => 'approved', 'submitted_at' => now(), 'reviewed_by' => $operator->id, 'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->postJson('/api/support-chat/donor', ['body' => 'Pertanyaan donasi'])->assertCreated();
        $this->getJson('/api/support-chat/recipient')->assertJsonCount(0, 'data');
        Sanctum::actingAs($operator);
        $this->getJson('/api/support-inbox')->assertOk()->assertJsonFragment(['user_id' => $owner->id, 'channel' => 'donor']);
        $this->postJson('/api/support-inbox/'.$owner->id.'/donor', ['body' => 'Bantuan untuk donasi'])->assertCreated()->assertJsonPath('data.sender_role', 'admin');
        $this->postJson('/api/support-inbox/'.$owner->id.'/recipient', ['body' => 'Tidak ada kanal'])->assertNotFound();
    }

    public function test_retries_are_idempotent_and_message_validation_is_enforced(): void
    {
        Sanctum::actingAs($owner = User::factory()->create());
        $data = ['body' => 'Pesan dengan retry', 'client_id' => '418b0f1c-ae42-46e5-909a-19bd896c38f8'];
        $id = $this->postJson('/api/support-chat/recipient', $data)->assertCreated()->json('data.id');
        $this->postJson('/api/support-chat/recipient', $data)->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson('/api/support-chat/recipient', [...$data, 'body' => 'Isi berbeda'])->assertStatus(409);
        $this->assertSame(1, SupportMessage::where('user_id', $owner->id)->count());
        foreach (['   ', str_repeat('a', 2001)] as $body) {
            $this->postJson('/api/support-chat/recipient', ['body' => $body])->assertUnprocessable();
        }
        $this->postJson('/api/support-chat/operator', ['body' => 'Invalid channel'])->assertNotFound();
    }

    public function test_suspended_user_and_nonstaff_web_actions_are_blocked(): void
    {
        Sanctum::actingAs(User::factory()->create(['account_status' => 'blocked']));
        $this->getJson('/api/support-chat/recipient')->assertForbidden();
        $this->getJson('/api/notifications?channel=recipient')->assertForbidden();
        $this->actingAs(User::factory()->create());
        Livewire::test(SupportMessages::class)->assertForbidden();
    }
}
