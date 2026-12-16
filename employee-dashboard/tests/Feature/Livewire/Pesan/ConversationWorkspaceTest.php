<?php

namespace Tests\Feature\Livewire\Pesan;

use App\Events\PesanDikirim;
use App\Livewire\Pesan\ConversationWorkspace;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Pesan;
use App\Models\Role;
use App\Models\Tugas;
use App\Models\User2;
use App\Queries\ConversationQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ConversationWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User2 $staff;

    private User2 $kadiv;

    private User2 $hrd;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([PesanDikirim::class]);

        Role::insert([
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'Staff'],
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'Kadiv'],
            ['id_role' => 'ROLE-HRD', 'nama_role' => 'HRD'],
        ]);

        Divisi::create([
            'id_divisi' => 'DIV-IT',
            'kode_divisi' => 'IT',
            'nama_divisi' => 'Teknologi Informasi',
            'status_aktif' => 'Aktif',
        ]);

        $this->staff = $this->account('KRY-S', 'Staff Satu', 'DIV-IT', 'ROLE-STAFF', 'staff.satu');
        $this->kadiv = $this->account('KRY-K', 'Kadiv Satu', 'DIV-IT', 'ROLE-KADIV', 'kadiv.satu');
        $this->hrd = $this->account('KRY-H', 'HRD Satu', 'DIV-IT', 'ROLE-HRD', 'hrd.satu');
    }

    private function account(string $id, string $nama, string $divisi, string $role, string $username): User2
    {
        Karyawan::create([
            'id_karyawan' => $id,
            'nama' => $nama,
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => $nama,
            'divisi_id_divisi' => $divisi,
        ]);

        return User2::create([
            'id_user' => 'USR-'.$id,
            'username' => $username,
            'password' => Hash::make('pass123'),
            'role_id_role' => $role,
            'karyawan_id_karyawan' => $id,
        ]);
    }

    private function message(string $id, User2 $from, User2 $to, string $body, ?string $parent = null, ?string $tugasId = null): Pesan
    {
        return Pesan::create([
            'id_pesan' => $id,
            'judul_pesan' => 'Topik',
            'deskripsi' => $body,
            'tipe' => 'pesan',
            'tanggal_pesan' => now()->toDateString(),
            'pengirim_id_user' => $from->id_user,
            'penerima_id_user' => $to->id_user,
            'balasan_dari_id_pesan' => $parent,
            'tugas_id_tugas' => $tugasId,
            'tugas_karyawan_id_karyawan' => $tugasId ? $to->karyawan_id_karyawan : null,
        ]);
    }

    private function tugas(): Tugas
    {
        return Tugas::create([
            'id_tugas' => 'T-1',
            'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
            'judul_tugas' => 'Desain Logo',
            'deskripsi' => 'Desain Logo desc',
            'deadline' => now()->addDays(10)->toDateString(),
            'progress' => '0',
            'status' => Tugas::STATUS_BARU,
            'tanggal_dibuat' => now(),
            'tanggal_update' => now(),
        ]);
    }

    public function test_conversation_list_keeps_one_entry_per_user(): void
    {
        $this->message('P-1', $this->staff, $this->kadiv, 'Halo');
        $this->message('P-2', $this->kadiv, $this->staff, 'Hai');
        $this->message('P-3', $this->staff, $this->kadiv, 'Pesan ketiga');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->assertViewHas('conversations', function (array $conversations): bool {
                $directConversation = collect($conversations)->firstWhere('name', 'Kadiv Satu');

                return count($conversations) === 2
                    && $directConversation !== null
                    && $directConversation['preview'] === 'Pesan ketiga';
            });
    }

    public function test_empty_company_channel_can_render_without_a_message_url(): void
    {
        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->assertSee('PT Silindo')
            ->assertSee(route('pesan'), false)
            ->assertSet('activeKey', ConversationQuery::CHANNEL_KEY);
    }

    public function test_task_linked_messages_stay_inside_the_person_conversation(): void
    {
        $tugas = $this->tugas();
        $this->message('P-1', $this->kadiv, $this->staff, 'Revisi desain', null, $tugas->id_tugas);
        $this->message('P-2', $this->staff, $this->kadiv, 'Siap, saya revisi');

        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->assertViewHas('conversations', function (array $conversations) use ($key): bool {
                $directConversation = collect($conversations)->firstWhere('key', $key);

                return $directConversation !== null
                    && in_array('pesan', $directConversation['types'], true)
                    && ! in_array('tugas', $directConversation['types'], true);
            })
            ->call('selectConversation', $key)
            ->assertViewHas('active', function (array $active): bool {
                $bodies = array_column($active['messages'], 'body');

                return in_array('Revisi desain', $bodies, true)
                    && in_array('Siap, saya revisi', $bodies, true);
            });
    }

    public function test_only_the_surat_filter_is_available(): void
    {
        $this->message('P-1', $this->staff, $this->kadiv, 'Halo');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->call('setFilter', 'tugas')
            ->assertSet('filter', '')
            ->call('setFilter', 'pesan')
            ->assertSet('filter', '')
            ->call('setFilter', 'surat')
            ->assertSet('filter', 'surat');
    }

    public function test_reply_updates_the_existing_conversation_without_a_new_root(): void
    {
        $root = $this->message('P-1', $this->kadiv, $this->staff, 'Halo');
        $this->message('P-2', $this->staff, $this->kadiv, 'Hai', 'P-1');

        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->call('selectConversation', $key)
            ->set('body', 'Baik, saya cek.')
            ->call('sendReply')
            ->assertHasNoErrors()
            ->assertSet('body', '');

        $this->assertSame(1, Pesan::whereNull('balasan_dari_id_pesan')->count());
        $this->assertDatabaseHas('pesans', [
            'pengirim_id_user' => $this->staff->id_user,
            'penerima_id_user' => $this->kadiv->id_user,
            'deskripsi' => 'Baik, saya cek.',
            'balasan_dari_id_pesan' => $root->id_pesan,
        ]);
        Event::assertDispatched(PesanDikirim::class);
    }

    public function test_new_message_to_existing_contact_reuses_the_thread(): void
    {
        $root = $this->message('P-1', $this->kadiv, $this->staff, 'Halo');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->dispatch('open-compose-message')
            ->set('composeDivisiId', 'DIV-IT')
            ->set('composeRecipientId', $this->kadiv->id_user)
            ->set('composeIsi', 'Pesan baru ke kontak lama')
            ->call('sendCompose')
            ->assertHasNoErrors()
            ->assertSet('showCompose', false)
            ->assertSet('activeKey', ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user));

        $this->assertSame(1, Pesan::whereNull('balasan_dari_id_pesan')->count());
        $this->assertDatabaseHas('pesans', [
            'deskripsi' => 'Pesan baru ke kontak lama',
            'balasan_dari_id_pesan' => $root->id_pesan,
            'judul_pesan' => 'Topik',
        ]);
    }

    public function test_compose_notice_when_recipient_already_has_a_thread(): void
    {
        $this->message('P-1', $this->kadiv, $this->staff, 'Halo');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->dispatch('open-compose-message')
            ->set('composeDivisiId', 'DIV-IT')
            ->set('composeRecipientId', $this->kadiv->id_user)
            ->assertSee('Percakapan dengan Kadiv Satu sudah ada.')
            ->assertDontSee('id="composeJudulWorkspace"', false);
    }

    public function test_compose_has_no_topic_field_for_a_new_contact(): void
    {
        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->dispatch('open-compose-message')
            ->set('composeDivisiId', 'DIV-IT')
            ->set('composeRecipientId', $this->kadiv->id_user)
            ->assertDontSee('Percakapan dengan Kadiv Satu sudah ada.')
            ->assertDontSee('id="composeJudulWorkspace"', false);
    }

    public function test_new_message_to_new_contact_creates_one_root(): void
    {
        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->dispatch('open-compose-message')
            ->set('composeDivisiId', 'DIV-IT')
            ->set('composeRecipientId', $this->kadiv->id_user)
            ->set('composeIsi', 'Halo pertama')
            ->call('sendCompose')
            ->assertHasNoErrors();

        $this->assertSame(1, Pesan::whereNull('balasan_dari_id_pesan')->count());
        $this->assertDatabaseHas('pesans', [
            'pengirim_id_user' => $this->staff->id_user,
            'penerima_id_user' => $this->kadiv->id_user,
            'deskripsi' => 'Halo pertama',
            'judul_pesan' => 'Halo pertama',
        ]);
    }

    public function test_reply_can_be_sent_with_only_an_attachment(): void
    {
        Storage::fake('private');

        $root = $this->message('P-1', $this->kadiv, $this->staff, 'Halo');
        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->call('selectConversation', $key)
            ->set('replyAttachment', UploadedFile::fake()->create('laporan.pdf', 120, 'application/pdf'))
            ->call('sendReply')
            ->assertHasNoErrors()
            ->assertSet('replyAttachment', null);

        $reply = Pesan::query()->whereNotNull('file_lampiran')->firstOrFail();

        $this->assertSame('', $reply->deskripsi);
        $this->assertSame($root->id_pesan, $reply->balasan_dari_id_pesan);
        $this->assertTrue(Storage::disk('private')->exists($reply->file_lampiran));
    }

    public function test_new_message_can_be_sent_with_only_an_attachment(): void
    {
        Storage::fake('private');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->dispatch('open-compose-message')
            ->set('composeDivisiId', 'DIV-IT')
            ->set('composeRecipientId', $this->kadiv->id_user)
            ->set('composeAttachment', UploadedFile::fake()->create('laporan.pdf', 120, 'application/pdf'))
            ->call('sendCompose')
            ->assertHasNoErrors()
            ->assertSet('showCompose', false);

        $message = Pesan::query()->whereNotNull('file_lampiran')->firstOrFail();

        $this->assertSame('', $message->deskripsi);
        $this->assertSame('Pesan baru', $message->judul_pesan);
        $this->assertTrue(Storage::disk('private')->exists($message->file_lampiran));
    }

    public function test_reply_rejects_an_unsupported_attachment_type(): void
    {
        Storage::fake('private');

        $this->message('P-1', $this->kadiv, $this->staff, 'Halo');
        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->call('selectConversation', $key)
            ->set('replyAttachment', UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'))
            ->call('sendReply')
            ->assertHasErrors('replyAttachment');

        $this->assertSame(1, Pesan::count());
    }

    public function test_reply_rejects_an_oversized_attachment(): void
    {
        Storage::fake('private');

        $this->message('P-1', $this->kadiv, $this->staff, 'Halo');
        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->call('selectConversation', $key)
            ->set('replyAttachment', UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf'))
            ->call('sendReply')
            ->assertHasErrors('replyAttachment');

        $this->assertSame(1, Pesan::count());
    }

    public function test_message_without_text_or_attachment_is_rejected(): void
    {
        $this->message('P-1', $this->kadiv, $this->staff, 'Halo');
        $key = ConversationQuery::pairKey($this->staff->id_user, $this->kadiv->id_user);

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->call('selectConversation', $key)
            ->call('sendReply')
            ->assertHasErrors('body');

        $this->assertSame(1, Pesan::count());
    }

    public function test_attachments_can_be_removed_before_sending(): void
    {
        Storage::fake('private');

        Livewire::actingAs($this->staff)
            ->test(ConversationWorkspace::class, ['mode' => 'staff'])
            ->dispatch('open-compose-message')
            ->set('composeAttachment', UploadedFile::fake()->create('laporan.pdf', 120, 'application/pdf'))
            ->call('removeComposeAttachment')
            ->assertSet('composeAttachment', null);
    }

    public function test_hrd_cannot_see_other_users_conversations_and_can_message_any_active_user(): void
    {
        Role::firstOrCreate(['id_role' => 'ROLE-SA'], ['nama_role' => 'superadmin']);
        $other = $this->account('KRY-O', 'Staff Lain', 'DIV-IT', 'ROLE-STAFF', 'staff.lain');
        $superadmin = $this->account('KRY-SA', 'Jeffry Bos', 'DIV-IT', 'ROLE-SA', 'superadmin');
        $this->message('P-1', $this->kadiv, $other, 'Pesan pribadi');
        $this->message('P-2', $this->kadiv, $superadmin, 'Pesan kadiv ke superadmin');

        Livewire::actingAs($this->hrd)
            ->test(ConversationWorkspace::class, ['mode' => 'hrd'])
            ->assertViewHas('conversations', function (array $conversations): bool {
                return count($conversations) === 1
                    && $conversations[0]['key'] === ConversationQuery::CHANNEL_KEY;
            })
            ->dispatch('open-compose-message')
            ->call('selectComposeRecipient', $superadmin->id_user)
            ->set('composeIsi', 'Halo Pak Jeffry')
            ->call('sendCompose')
            ->assertHasNoErrors()
            ->call('openCompose')
            ->call('selectComposeRecipient', $this->kadiv->id_user)
            ->set('composeIsi', 'Halo Kadiv')
            ->call('sendCompose')
            ->assertHasNoErrors();
    }
}
