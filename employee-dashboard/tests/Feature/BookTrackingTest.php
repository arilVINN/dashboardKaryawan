<?php

namespace Tests\Feature;

use App\Livewire\BookTrackingTable;
use App\Models\BookTracking;
use App\Models\Divisi;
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

class BookTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User2 $pbStaff;

    private User2 $pbStaffColleague;

    private User2 $pbKadiv;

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

        $this->pbStaff = $this->makeUser('KR001', 'US001', 'RL001', 'DV007', 'cindy');
        $this->pbStaffColleague = $this->makeUser('KR005', 'US005', 'RL001', 'DV007', 'staff_buku');
        $this->pbKadiv = $this->makeUser('KR002', 'US002', 'RL002', 'DV007', 'rohma');
        $this->otherStaff = $this->makeUser('KR003', 'US003', 'RL001', 'DV008', 'yovita');
        $this->direktur = $this->makeUser('KR004', 'US004', 'RL004', 'DV007', 'direktur');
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

    public function test_only_publikasi_buku_division_and_direktur_can_access_tracking_buku(): void
    {
        $this->actingAs($this->pbStaff)->get('/tracking-buku')->assertOk();
        $this->actingAs($this->pbKadiv)->get('/tracking-buku')->assertOk();
        $this->actingAs($this->direktur)->get('/tracking-buku')->assertOk();
        $this->actingAs($this->otherStaff)->get('/tracking-buku')->assertForbidden();
    }

    public function test_publikasi_buku_can_create_naskah_upload_green_files_and_download_original_names(): void
    {
        Storage::fake('private');

        Livewire::actingAs($this->pbStaff)
            ->test(BookTrackingTable::class)
            ->call('openCreateModal')
            ->set('penulis', 'Dr. Hendra Wijaya, M.Pd.')
            ->set('judul', 'Transformasi Kurikulum Merdeka')
            ->set('proses', 'Drafting')
            ->set('jenis_buku', 'Buku Ajar')
            ->set('asal_lead', 'Instagram Ads')
            ->set('penulisan', 'Konversi Disertasi')
            ->set('penerbit', 'PT Penerbit Silindo')
            ->set('sumber', 'Naskah')
            ->set('outline_file', UploadedFile::fake()->create('Outline_Hendra_ACC.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $book = BookTracking::first();
        $this->assertNotNull($book);
        $this->assertSame('Dr. Hendra Wijaya, M.Pd.', $book->penulis);
        $this->assertSame('DV007', $book->divisi_id_divisi);
        $this->assertStringEndsWith('__Outline_Hendra_ACC.pdf', (string) $book->outline_file);

        // Quick upload to the Draft green column
        Livewire::actingAs($this->pbKadiv)
            ->test(BookTrackingTable::class)
            ->call('openFileUploadModal', $book->id, 'draft_file')
            ->set('quickFile', UploadedFile::fake()->create('Draft_Final_Hendra.docx', 150))
            ->call('saveQuickFile')
            ->assertHasNoErrors();

        $book->refresh();
        $this->assertStringEndsWith('__Draft_Final_Hendra.docx', (string) $book->draft_file);

        // Download works for PB and preserves original filename, forbidden for other divisions
        $res = $this->actingAs($this->pbStaff)->get(FileStorage::url($book->outline_file));
        $res->assertOk();
        $this->assertStringContainsString('Outline_Hendra_ACC.pdf', (string) $res->headers->get('content-disposition'));

        $this->actingAs($this->otherStaff)->get(FileStorage::url($book->outline_file))->assertForbidden();
    }

    public function test_publikasi_buku_staff_share_records_and_other_division_records_are_excluded(): void
    {
        $sharedBook = BookTracking::create([
            'divisi_id_divisi' => 'DV007',
            'created_by_user_id' => $this->pbStaff->id_user,
            'penulis' => 'Penulis Bersama',
            'judul' => 'Naskah Divisi Buku',
            'proses' => 'DP',
            'jenis_buku' => 'Buku Ajar',
        ]);
        BookTracking::create([
            'divisi_id_divisi' => 'DV008',
            'created_by_user_id' => $this->otherStaff->id_user,
            'penulis' => 'Penulis Divisi Lain',
            'judul' => 'Naskah Bukan Divisi Buku',
            'proses' => 'DP',
            'jenis_buku' => 'Buku Ajar',
        ]);

        Livewire::actingAs($this->pbStaff)
            ->test(BookTrackingTable::class)
            ->assertSee('Naskah Divisi Buku')
            ->assertDontSee('Naskah Bukan Divisi Buku');

        Livewire::actingAs($this->pbStaffColleague)
            ->test(BookTrackingTable::class)
            ->assertSee('Naskah Divisi Buku')
            ->assertDontSee('Naskah Bukan Divisi Buku')
            ->call('updateProses', $sharedBook->id, 'Drafting');

        $this->assertSame('Drafting', $sharedBook->fresh()->proses);
    }
}
