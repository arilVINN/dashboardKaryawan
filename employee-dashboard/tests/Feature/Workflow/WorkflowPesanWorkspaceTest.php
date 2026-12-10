<?php

namespace Tests\Feature\Workflow;

use App\Livewire\Pesan\ConversationWorkspace;
use App\Models\Pesan;
use App\Queries\ConversationQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The pesan inbox is a two-pane workspace: a path with a message id must open
 * the containing conversation, highlight that message, and leave the inbox on
 * the list when the message is unknown or out of scope.
 */
class WorkflowPesanWorkspaceTest extends TestCase
{
    use RefreshDatabase;
    use WorkflowSetup;

    private Pesan $root;

    private Pesan $reply;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->setUpWorkflowActors();

        $this->root = Pesan::create([
            'id_pesan' => 'PSN-WS-001',
            'judul_pesan' => 'Rapat Mingguan',
            'deskripsi' => 'Agenda rapat mingguan.',
            'tipe' => 'pesan',
            'tanggal_pesan' => now()->toDateString(),
            'pengirim_id_user' => $this->kadiv->id_user,
            'penerima_id_user' => $this->staff->id_user,
        ]);

        $this->reply = Pesan::create([
            'id_pesan' => 'PSN-WS-002',
            'judul_pesan' => 'Rapat Mingguan',
            'deskripsi' => 'Siap, saya hadir.',
            'tipe' => 'pesan',
            'tanggal_pesan' => now()->toDateString(),
            'pengirim_id_user' => $this->staff->id_user,
            'penerima_id_user' => $this->kadiv->id_user,
            'balasan_dari_id_pesan' => $this->root->id_pesan,
        ]);
    }

    public function test_staff_path_with_any_message_id_opens_the_conversation_and_highlights_it(): void
    {
        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        $this->actingAs($this->staff)
            ->get(route('pesan.show', $this->root->id_pesan))
            ->assertOk()
            ->assertViewHas('activeMessageId', $this->root->id_pesan);

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, [
                'mode' => 'staff',
                'messageId' => $this->root->id_pesan,
            ])
            ->assertSet('activeKey', $key)
            ->assertSet('focusedMessageId', $this->root->id_pesan)
            ->assertDispatched('pesan-url-changed');

        // A reply id resolves to the same conversation and highlights the reply.
        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, [
                'mode' => 'staff',
                'messageId' => $this->reply->id_pesan,
            ])
            ->assertSet('activeKey', $key)
            ->assertSet('focusedMessageId', $this->reply->id_pesan);
    }

    public function test_unknown_or_foreign_message_leaves_the_inbox_on_the_list_without_404(): void
    {
        $other = $this->makeWorkflowActor(
            'OTH3',
            'staff.other3',
            'ROLE-STAFF',
            'DIV-IT',
            'Staff Lain',
            'Staff IT',
        );

        $foreign = Pesan::create([
            'id_pesan' => 'PSN-WS-FOREIGN',
            'judul_pesan' => 'Pesan Orang Lain',
            'deskripsi' => 'Tidak boleh dibuka.',
            'tipe' => 'pesan',
            'tanggal_pesan' => now()->toDateString(),
            'pengirim_id_user' => $this->kadiv->id_user,
            'penerima_id_user' => $other->id_user,
        ]);

        $this->actingAs($this->staff)
            ->get(route('pesan.show', 'PSN-WS-TIDAK-ADA'))
            ->assertOk()
            ->assertViewHas('activeMessageId', 'PSN-WS-TIDAK-ADA');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, [
                'mode' => 'staff',
                'messageId' => 'PSN-WS-TIDAK-ADA',
            ])
            ->assertSet('activeKey', null)
            ->assertSet('focusedMessageId', null)
            ->assertDispatched('pesan-not-found');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, [
                'mode' => 'staff',
                'messageId' => $foreign->id_pesan,
            ])
            ->assertSet('activeKey', null)
            ->assertDispatched('pesan-not-found');
    }

    public function test_kadiv_and_hrd_workspaces_open_the_same_conversation(): void
    {
        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        $this->actingAs($this->kadiv)
            ->get(route('kadiv.pesan.show', $this->reply->id_pesan))
            ->assertOk()
            ->assertViewHas('activeMessageId', $this->reply->id_pesan);

        Livewire::actingAs($this->kadiv)
            ->test(ConversationWorkspace::class, [
                'mode' => 'kadiv',
                'messageId' => $this->reply->id_pesan,
            ])
            ->assertSet('activeKey', $key)
            ->assertSet('focusedMessageId', $this->reply->id_pesan);

        // HRD monitors every conversation but does not get a reply box.
        $this->actingAs($this->hrd)
            ->get(route('hrd.pesan.show', $this->root->id_pesan))
            ->assertOk()
            ->assertViewHas('activeMessageId', $this->root->id_pesan);

        Livewire::actingAs($this->hrd)
            ->test(ConversationWorkspace::class, [
                'mode' => 'hrd',
                'messageId' => $this->root->id_pesan,
            ])
            ->assertSet('activeKey', $key)
            ->assertSet('focusedMessageId', $this->root->id_pesan);

        // Direktur has read-only access to the HRD workspace.
        Livewire::actingAs($this->direktur)
            ->test(ConversationWorkspace::class, [
                'mode' => 'hrd',
                'messageId' => $this->root->id_pesan,
            ])
            ->assertSet('activeKey', $key)
            ->assertSet('focusedMessageId', $this->root->id_pesan);
    }

    public function test_back_to_list_dispatches_the_closing_event_and_legacy_detail_page_still_works(): void
    {
        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, [
                'mode' => 'staff',
                'messageId' => $this->root->id_pesan,
            ])
            ->assertSet('activeKey', ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user))
            ->call('backToList')
            ->assertSet('activeKey', null)
            ->assertSet('focusedMessageId', null)
            ->assertDispatched('pesan-url-closed');

        $this->actingAs($this->staff)
            ->get(route('pesan.detail', $this->root->id_pesan))
            ->assertOk();
    }
}
