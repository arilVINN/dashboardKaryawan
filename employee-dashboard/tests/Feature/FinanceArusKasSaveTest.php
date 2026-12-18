<?php

namespace Tests\Feature;

use App\Models\CoaAkun;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\KPemasukan;
use App\Models\KPengeluaran;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceArusKasSaveTest extends TestCase
{
    use RefreshDatabase;

    private User2 $finance;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'Kadiv'],
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'Staff'],
        ]);

        Divisi::create(['id_divisi' => 'DIV-FIN', 'kode_divisi' => 'FIN', 'nama_divisi' => 'Finance & Accounting', 'status_aktif' => 'Aktif']);
        Divisi::create(['id_divisi' => 'DIV-IT', 'kode_divisi' => 'IT', 'nama_divisi' => 'Information Technology', 'status_aktif' => 'Aktif']);

        Karyawan::create([
            'id_karyawan' => 'KRY-FIN',
            'nama' => 'Finance Lead',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Kadiv Finance',
            'divisi_id_divisi' => 'DIV-FIN',
        ]);

        $this->finance = User2::create([
            'id_user' => 'USR-FIN',
            'username' => 'finance.lead',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-FIN',
        ]);

        foreach ([
            ['1110', 'Kas', 'Aset'],
            ['4110', 'Pendapatan Jasa Konsultasi', 'Pendapatan'],
            ['7500', 'Pendapatan Lain - Lain', 'Pendapatan'],
            ['7700', 'Biaya Lain - Lain', 'Beban'],
        ] as [$kode, $nama, $kelompok]) {
            CoaAkun::create([
                'kode' => $kode,
                'nama' => $nama,
                'kelompok' => $kelompok,
                'aktif' => true,
            ]);
        }
    }

    public function test_catat_kas_masuk_from_arus_kas_saves_record_and_journal(): void
    {
        Storage::fake('private');

        $response = $this->actingAs($this->finance)->post(route('kadiv.keuangan.pemasukan.store'), [
            'tanggal_masuk' => '2026-12-18',
            'kategori_pemasukan' => 'Proyek',
            'nominal' => 50000,
            'divisi_id_divisi' => 'DIV-IT',
            'keterangan' => 'Pembayaran proyek',
            'bukti_dokumen' => UploadedFile::fake()->image('bukti.png'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Pemasukan kas berhasil dicatat.');

        $row = KPemasukan::firstOrFail();

        $this->assertSame('IN26120001', $row->kode_transaksi);
        $this->assertSame('DIV-IT', $row->divisi_id_divisi);
        $this->assertNotNull($row->bukti_dokumen);
        Storage::disk('private')->assertExists($row->bukti_dokumen);

        $this->assertDatabaseHas('jurnal_entries', [
            'source_type' => KPemasukan::class,
            'source_id' => $row->id_kp,
        ]);

        // Second save must still succeed and get a unique code.
        $this->actingAs($this->finance)->post(route('kadiv.keuangan.pemasukan.store'), [
            'tanggal_masuk' => '2026-12-18',
            'kategori_pemasukan' => 'Layanan / Jasa',
            'nominal' => 75000,
            'keterangan' => 'Pembayaran jasa',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(2, KPemasukan::count());
        $this->assertSame(2, KPemasukan::distinct()->count('kode_transaksi'));
    }

    public function test_catat_kas_keluar_from_arus_kas_saves_record_and_journal(): void
    {
        Storage::fake('private');

        $response = $this->actingAs($this->finance)->post(route('kadiv.keuangan.pengeluaran.store'), [
            'divisi_id_divisi' => 'DIV-IT',
            'nominal' => 250000,
            'tanggal_cair' => '2026-12-18',
            'metode_pembayaran' => 'Kas Kecil',
            'keterangan' => 'Biaya operasional',
            'bukti_pencairan' => UploadedFile::fake()->image('nota.png'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Pengeluaran berhasil dicatat.');

        $row = KPengeluaran::firstOrFail();

        $this->assertSame('OUT26120001', $row->kode_pengeluaran);
        $this->assertSame('DIV-IT', $row->divisi_id_divisi);
        $this->assertNotNull($row->bukti_pencairan);
        Storage::disk('private')->assertExists($row->bukti_pencairan);

        $this->assertDatabaseHas('jurnal_entries', [
            'source_type' => KPengeluaran::class,
            'source_id' => $row->id_kpengeluaran,
        ]);

        // Second save must still succeed and get a unique code.
        $this->actingAs($this->finance)->post(route('kadiv.keuangan.pengeluaran.store'), [
            'divisi_id_divisi' => 'DIV-IT',
            'nominal' => 100000,
            'tanggal_cair' => '2026-12-18',
            'metode_pembayaran' => 'Transfer Bank',
            'keterangan' => 'Biaya lain',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(2, KPengeluaran::count());
        $this->assertSame(2, KPengeluaran::distinct()->count('kode_pengeluaran'));
    }
}
