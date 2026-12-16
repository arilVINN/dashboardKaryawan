<?php

namespace Tests\Feature;

use App\Livewire\JournalTrackingTable;
use App\Models\Divisi;
use App\Models\JournalTracking;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use App\Support\FileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class JournalTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User2 $pjStaff;

    private User2 $pjStaffColleague;

    private User2 $pjKadiv;

    private User2 $otherStaff;

    private User2 $direktur;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['id_role' => 'RL001', 'nama_role' => 'staff']);
        Role::create(['id_role' => 'RL002', 'nama_role' => 'kadiv']);
        Role::create(['id_role' => 'RL004', 'nama_role' => 'direktur']);

        Divisi::create([
            'id_divisi' => 'DV007',
            'kode_divisi' => 'PB',
            'nama_divisi' => 'Publikasi Buku',
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DV008',
            'kode_divisi' => 'PJ',
            'nama_divisi' => 'Publikasi Jurnal',
            'status_aktif' => 'Aktif',
        ]);

        $this->pjStaff = $this->makeUser('KR001', 'US001', 'RL001', 'DV008', 'yovita');
        $this->pjStaffColleague = $this->makeUser('KR005', 'US005', 'RL001', 'DV008', 'staff_jurnal');
        $this->pjKadiv = $this->makeUser('KR002', 'US002', 'RL002', 'DV008', 'kadiv_jurnal');
        $this->otherStaff = $this->makeUser('KR003', 'US003', 'RL001', 'DV007', 'cindy');
        $this->direktur = $this->makeUser('KR004', 'US004', 'RL004', 'DV008', 'direktur');
    }

    private function makeUser(string $krId, string $usId, string $roleId, string $divId, string $username): User2
    {
        Karyawan::create([
            'id_karyawan' => $krId,
            'nama' => ucfirst($username),
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => $divId,
            'status_aktif' => 'Aktif',
        ]);

        return User2::create([
            'id_user' => $usId,
            'username' => $username,
            'password' => Hash::make('pass123'),
            'role_id_role' => $roleId,
            'karyawan_id_karyawan' => $krId,
        ]);
    }

    public function test_only_publikasi_jurnal_division_and_direktur_can_access_tracking_jurnal(): void
    {
        $this->actingAs($this->pjStaff)->get('/tracking-jurnal')->assertOk();
        $this->actingAs($this->pjKadiv)->get('/tracking-jurnal')->assertOk();
        $this->actingAs($this->direktur)->get('/tracking-jurnal')->assertOk();
        $this->actingAs($this->otherStaff)->get('/tracking-jurnal')->assertForbidden();
    }

    public function test_can_create_non_meira_and_meira_records_upload_files_and_toggle_done(): void
    {
        Storage::fake('private');

        // 1. Create Non-Meira record
        Livewire::actingAs($this->pjStaff)
            ->test(JournalTrackingTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Maria Goretti Catur Yuantari')
            ->set('no_invoice', UploadedFile::fake()->create('PA260001.pdf', 100, 'application/pdf'))
            ->set('afiliasi', 'Universitas Dian Nuswantoro')
            ->set('alamat_email', 'mgcatur.yuantari@dsn.dinus.ac.id')
            ->set('judul', 'Analysis of risk factors for pesticide')
            ->set('bahasa', 'Inggris')
            ->set('scope', 'Kesehatan')
            ->set('indeksasi', 'Scopus Q3')
            ->set('publisher', 'Nusa Agency')
            ->set('kontak_pic', 'Admin - Sabil')
            ->set('target_terbit', 'March')
            ->set('harga_pub', '18000000')
            ->set('harga_jual', '28000000')
            ->set('bukti_tf_file', UploadedFile::fake()->create('PA260001.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $nonMeira = JournalTracking::where('kategori', JournalTracking::KATEGORI_NON_MEIRA)->first();
        $this->assertNotNull($nonMeira);
        $this->assertStringEndsWith('__PA260001.pdf', (string) $nonMeira->no_invoice);
        $this->assertSame('DV008', $nonMeira->divisi_id_divisi);
        $this->assertSame(18000000, $nonMeira->harga_pub);
        $this->assertSame(28000000, $nonMeira->harga_jual);
        $this->assertFalse($nonMeira->is_done);
        $this->assertStringEndsWith('__PA260001.pdf', (string) $nonMeira->bukti_tf_file);

        // Quick upload LOA & toggle Done
        Livewire::actingAs($this->pjKadiv)
            ->test(JournalTrackingTable::class)
            ->call('openFileUploadModal', $nonMeira->id, 'loa_file')
            ->set('quickFile', UploadedFile::fake()->create('LOA_Maria.pdf', 80, 'application/pdf'))
            ->call('saveQuickFile')
            ->assertHasNoErrors()
            ->call('toggleDone', $nonMeira->id);

        $nonMeira->refresh();
        $this->assertTrue($nonMeira->is_done);
        $this->assertStringEndsWith('__LOA_Maria.pdf', (string) $nonMeira->loa_file);

        // Secure file download check
        $this->actingAs($this->pjStaff)
            ->get(FileStorage::url($nonMeira->loa_file))
            ->assertOk();

        // 2. Switch to Meira tab and create Meira record
        Livewire::actingAs($this->pjStaff)
            ->test(JournalTrackingTable::class)
            ->call('switchTab', JournalTracking::KATEGORI_MEIRA)
            ->call('openCreateModal')
            ->set('nama', 'Zakaria, Hipdi')
            ->set('receipt', UploadedFile::fake()->create('PAJM26001.pdf', 100, 'application/pdf'))
            ->set('afiliasi', 'Universitas Pelita')
            ->set('alamat_email', 'zakakayla@gmail.com')
            ->set('judul', 'Strategy of Behavior')
            ->set('bahasa', 'Inggris')
            ->set('scope', 'Hukum')
            ->set('jurnal', 'Internasional')
            ->set('kontak_pic', 'Admin - P Dea')
            ->set('is_done', true)
            ->call('save')
            ->assertHasNoErrors();

        $meira = JournalTracking::where('kategori', JournalTracking::KATEGORI_MEIRA)->first();
        $this->assertNotNull($meira);
        $this->assertStringEndsWith('__PAJM26001.pdf', (string) $meira->receipt);
        $this->assertSame('Internasional', $meira->jurnal);
        $this->assertTrue($meira->is_done);
    }

    public function test_journal_staff_share_records_and_other_division_records_are_excluded(): void
    {
        $sharedRecord = JournalTracking::create([
            'divisi_id_divisi' => 'DV008',
            'created_by_user_id' => $this->pjStaff->id_user,
            'kategori' => JournalTracking::KATEGORI_NON_MEIRA,
            'nama' => 'Penulis Bersama',
            'judul' => 'Artikel Divisi Jurnal',
        ]);
        JournalTracking::create([
            'divisi_id_divisi' => 'DV007',
            'created_by_user_id' => $this->otherStaff->id_user,
            'kategori' => JournalTracking::KATEGORI_NON_MEIRA,
            'nama' => 'Penulis Divisi Lain',
            'judul' => 'Data Bukan Divisi Jurnal',
        ]);

        Livewire::actingAs($this->pjStaff)
            ->test(JournalTrackingTable::class)
            ->assertSee('Artikel Divisi Jurnal')
            ->assertDontSee('Data Bukan Divisi Jurnal');

        Livewire::actingAs($this->pjStaffColleague)
            ->test(JournalTrackingTable::class)
            ->assertSee('Artikel Divisi Jurnal')
            ->assertDontSee('Data Bukan Divisi Jurnal')
            ->call('toggleDone', $sharedRecord->id);

        $this->assertTrue($sharedRecord->fresh()->is_done);
    }

    public function test_unsafe_link_schemes_are_rejected_and_legacy_unsafe_links_are_hidden(): void
    {
        Livewire::actingAs($this->pjStaff)
            ->test(JournalTrackingTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Penulis Link Berbahaya')
            ->set('judul', 'Artikel Link Berbahaya')
            ->set('bahasa', 'Inggris')
            ->set('link_jurnal', 'javascript:alert(1)')
            ->set('link_published', 'data:text/html,<script>alert(1)</script>')
            ->call('save')
            ->assertHasErrors(['link_jurnal', 'link_published']);

        $this->assertDatabaseMissing('journal_trackings', [
            'nama' => 'Penulis Link Berbahaya',
        ]);

        JournalTracking::create([
            'divisi_id_divisi' => 'DV008',
            'created_by_user_id' => $this->pjStaff->id_user,
            'kategori' => JournalTracking::KATEGORI_NON_MEIRA,
            'nama' => 'Penulis Lama',
            'judul' => 'Artikel Lama',
            'bahasa' => 'Inggris',
            'link_jurnal' => 'javascript:alert(1)',
            'link_published' => 'javascript:alert(2)',
        ]);

        Livewire::actingAs($this->pjStaff)
            ->test(JournalTrackingTable::class)
            ->assertSee('Artikel Lama')
            ->assertDontSee('javascript:alert', false);
    }

    public function test_other_division_name_containing_jurnal_is_denied(): void
    {
        Divisi::create([
            'id_divisi' => 'DV-JRN',
            'kode_divisi' => 'JRN',
            'nama_divisi' => 'Jurnalistik',
            'status_aktif' => 'Aktif',
        ]);
        $journalistic = $this->makeUser('KR-JRN', 'US-JRN', 'RL001', 'DV-JRN', 'jurnalistikstaff');

        $this->actingAs($journalistic)->get('/tracking-jurnal')->assertForbidden();
    }

    public function test_create_modal_renders_each_file_input_only_once(): void
    {
        $component = Livewire::actingAs($this->pjStaff)
            ->test(JournalTrackingTable::class)
            ->call('openCreateModal');

        $html = $component->html();

        $this->assertSame(1, substr_count($html, 'wire:model="no_invoice"'));
        $this->assertSame(1, substr_count($html, 'wire:model="receipt"'));
        $this->assertSame(1, substr_count($html, 'wire:model="loa_file"'));
        $this->assertSame(1, substr_count($html, 'wire:model="bukti_tf_file"'));
    }
}
