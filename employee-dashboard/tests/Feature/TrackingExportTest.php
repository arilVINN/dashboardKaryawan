<?php

namespace Tests\Feature;

use App\Models\BookTracking;
use App\Models\Divisi;
use App\Models\JournalTracking;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TrackingExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_and_journal_tracking_excel_exports_respect_division_access(): void
    {
        $roleStaff = Role::create(['id_role' => 'RL001', 'nama_role' => 'staff']);
        $divBuku = Divisi::create(['id_divisi' => 'DV007', 'kode_divisi' => 'PB', 'nama_divisi' => 'Publikasi Buku', 'status_aktif' => 'Aktif']);
        $divJurnal = Divisi::create(['id_divisi' => 'DV008', 'kode_divisi' => 'PJ', 'nama_divisi' => 'Publikasi Jurnal', 'status_aktif' => 'Aktif']);

        Karyawan::create([
            'id_karyawan' => 'KR001',
            'nama' => 'Cindy',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => $divBuku->id_divisi,
            'status_aktif' => 'Aktif',
        ]);
        $bukuUser = User2::create([
            'id_user' => 'US001',
            'username' => 'cindy',
            'password' => Hash::make('pass123'),
            'role_id_role' => $roleStaff->id_role,
            'karyawan_id_karyawan' => 'KR001',
        ]);

        Karyawan::create([
            'id_karyawan' => 'KR002',
            'nama' => 'Yovita',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => $divJurnal->id_divisi,
            'status_aktif' => 'Aktif',
        ]);
        $jurnalUser = User2::create([
            'id_user' => 'US002',
            'username' => 'yovita',
            'password' => Hash::make('pass123'),
            'role_id_role' => $roleStaff->id_role,
            'karyawan_id_karyawan' => 'KR002',
        ]);

        BookTracking::create([
            'divisi_id_divisi' => $divBuku->id_divisi,
            'created_by_user_id' => $bukuUser->id_user,
            'penulis' => 'Dr. Hendra',
            'judul' => 'Buku Kurikulum',
            'proses' => 'Drafting',
            'jenis_buku' => 'Buku Ajar',
        ]);

        JournalTracking::create([
            'divisi_id_divisi' => $divJurnal->id_divisi,
            'created_by_user_id' => $jurnalUser->id_user,
            'kategori' => JournalTracking::KATEGORI_NON_MEIRA,
            'nama' => 'Penulis Jurnal',
            'judul' => 'Artikel Ilmiah',
            'bahasa' => 'Inggris',
        ]);

        JournalTracking::create([
            'divisi_id_divisi' => $divJurnal->id_divisi,
            'created_by_user_id' => $jurnalUser->id_user,
            'kategori' => JournalTracking::KATEGORI_MEIRA,
            'nama' => 'Penulis Meira',
            'judul' => 'Artikel Meira',
            'bahasa' => 'Indonesia',
            'harga_pub' => 1500000,
            'harga_jual' => 2500000,
        ]);

        // Book tracking page shows Export Excel button & export downloads xlsx for PB; PJ forbidden
        $this->actingAs($bukuUser)
            ->get('/tracking-buku')
            ->assertOk()
            ->assertSee('Export Excel');

        $bookRes = $this->actingAs($bukuUser)
            ->get('/tracking-buku/export');
        $bookRes->assertOk();
        $this->assertStringContainsString('Tracking_Buku_', (string) $bookRes->headers->get('content-disposition'));

        $this->actingAs($jurnalUser)
            ->get('/tracking-buku/export')
            ->assertForbidden();

        // Journal tracking page shows Export Excel button & exports both Non-Meira and Meira; PB forbidden
        $this->actingAs($jurnalUser)
            ->get('/tracking-jurnal')
            ->assertOk()
            ->assertSee('Export Excel');

        $nonMeiraRes = $this->actingAs($jurnalUser)
            ->get('/tracking-jurnal/export?kategori=non_meira');
        $nonMeiraRes->assertOk();
        $this->assertStringContainsString('Tracking_Jurnal_Non_Meira_', (string) $nonMeiraRes->headers->get('content-disposition'));

        $meiraRes = $this->actingAs($jurnalUser)
            ->get('/tracking-jurnal/export?kategori=meira');
        $meiraRes->assertOk();
        $this->assertStringContainsString('Tracking_Jurnal_Meira_', (string) $meiraRes->headers->get('content-disposition'));

        $this->actingAs($bukuUser)
            ->get('/tracking-jurnal/export')
            ->assertForbidden();
    }
}
