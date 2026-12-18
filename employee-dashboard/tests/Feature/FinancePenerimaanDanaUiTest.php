<?php

namespace Tests\Feature;

use App\Exceptions\PermintaanSudahDiprosesException;
use App\Livewire\Finance\ManajemenDana;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\KPenerimaanDana;
use App\Models\KPermintDana;
use App\Models\Notifikasi;
use App\Models\Role;
use App\Models\User2;
use App\Services\Finance\PenerimaanDanaService;
use App\Support\FileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FinancePenerimaanDanaUiTest extends TestCase
{
    use RefreshDatabase;

    private User2 $finance;

    private User2 $itHead;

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
        Karyawan::create([
            'id_karyawan' => 'KRY-IT',
            'nama' => 'IT Lead',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Kadiv IT',
            'divisi_id_divisi' => 'DIV-IT',
        ]);

        $this->finance = User2::create([
            'id_user' => 'USR-FIN',
            'username' => 'finance.lead',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-FIN',
        ]);
        $this->itHead = User2::create([
            'id_user' => 'USR-IT',
            'username' => 'it.lead',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-IT',
        ]);
    }

    private function penerimaan(
        string $id = 'PDN-FIN-1',
        string $status = KPenerimaanDana::STATUS_MENUNGGU,
        string $divisi = 'DIV-IT',
        string $judul = 'Pembayaran proyek IT',
    ): KPenerimaanDana {
        return KPenerimaanDana::create([
            'id_penerimaan' => $id,
            'nomor_penerimaan' => 'RCV'.str_replace('-', '', $id),
            'judul_penerimaan' => $judul,
            'sumber_dana' => 'Penjualan layanan',
            'nominal_diterima' => 2500000,
            'tanggal_terima' => '2026-11-01',
            'keterangan' => 'Transfer dari klien.',
            'invoice' => 'keuangan/penerimaan/invoice/inv.pdf',
            'bukti_transfer' => 'keuangan/penerimaan/bukti-transfer/bt.png',
            'status' => $status,
            'divisi_id_divisi' => $divisi,
            'user_id_user' => $this->itHead->id_user,
        ]);
    }

    public function test_penerimaan_tab_renders_newest_form_fields_and_counts(): void
    {
        $this->penerimaan('PDN-1');
        $this->penerimaan('PDN-2', KPenerimaanDana::STATUS_DITERIMA, 'DIV-IT', 'Penerimaan sudah diproses');

        $response = $this->actingAs($this->finance)
            ->get('/kadiv/keuangan/manajemen-dana?tab=penerimaan');

        $response->assertOk()
            ->assertSee('Penerimaan dana')
            ->assertSee('Permintaan dana')
            ->assertSee('Verifikasi laporan L/R')
            ->assertSee('Penerimaan')
            ->assertSee('Divisi / pengaju')
            ->assertSee('Sumber dana')
            ->assertSee('Tanggal terima')
            ->assertSee('Invoice')
            ->assertSee('Bukti transfer')
            ->assertSee('Pembayaran proyek IT')
            ->assertSee('Penjualan layanan')
            ->assertSee('Rp 2.500.000')
            ->assertSee('1 Nov 2026')
            ->assertSee('Menunggu')
            ->assertSee('Diterima')
            ->assertSee('Menampilkan 1-2 dari 2 penerimaan')
            ->assertSee('Detail');

        $this->actingAs($this->finance)
            ->get('/kadiv/keuangan/manajemen-dana?tab=penerimaan&status=menunggu')
            ->assertOk()
            ->assertSee('Pembayaran proyek IT')
            ->assertDontSee('Penerimaan sudah diproses');
    }

    public function test_pengajuan_table_shows_tenggat_and_lampiran_columns(): void
    {
        KPermintDana::create([
            'id_kpd' => 'KPD-NEW-1',
            'nomor_pengajuan' => 'REQ-NEW-001',
            'judul_pengajuan' => 'Pengadaan perangkat',
            'keperluan' => 'Pembelian laptop tim IT',
            'waktu_tenggat' => '2026-11-20',
            'nominal_diajukan' => 2500000,
            'lampiran_proposal' => 'keuangan/proposal/proposal.pdf',
            'status' => KPermintDana::STATUS_MENUNGGU,
            'divisi_id_divisi' => 'DIV-IT',
            'user_id_user' => $this->itHead->id_user,
        ]);

        $this->actingAs($this->finance)
            ->get('/kadiv/keuangan/manajemen-dana?tab=permintaan')
            ->assertOk()
            ->assertSee('Tenggat')
            ->assertSee('Lampiran')
            ->assertSee('20 Nov 2026')
            ->assertSee(FileStorage::url('keuangan/proposal/proposal.pdf'), false);
    }

    public function test_finance_can_terima_penerimaan_and_pengaju_is_notified(): void
    {
        $record = $this->penerimaan();

        Livewire::actingAs($this->finance)
            ->test(ManajemenDana::class)
            ->call('setTab', 'penerimaan')
            ->call('openPenerimaanDetail', $record->id_penerimaan)
            ->assertSet('showPenerimaanDetail', true)
            ->assertSee('Detail penerimaan')
            ->assertSee('Transfer dari klien.')
            ->call('terimaPenerimaan', $record->id_penerimaan)
            ->assertSet('showPenerimaanDetail', false)
            ->assertDispatched('laporan-toast', message: 'Penerimaan dana diterima', type: 'success');

        $this->assertSame(KPenerimaanDana::STATUS_DITERIMA, $record->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'user_id_user' => $this->finance->id_user,
            'aksi' => 'terima_penerimaan_dana',
            'target_tipe' => 'penerimaan_dana',
            'target_id' => $record->id_penerimaan,
        ]);

        $notif = Notifikasi::where('user_id_user', $this->itHead->id_user)
            ->where('judul_notifikasi', 'Penerimaan Dana Diterima')
            ->firstOrFail();

        $this->assertSame(Notifikasi::RELATED_PENERIMAAN_DANA, $notif->related_type);
        $this->assertSame(route('kadiv.penerimaanDana.riwayat'), $notif->urlFor($this->itHead));
        $this->assertSame(
            route('kadiv.keuangan.manajemenDana', ['tab' => 'penerimaan']),
            $notif->urlFor($this->finance)
        );
    }

    public function test_finance_can_tolak_penerimaan(): void
    {
        $record = $this->penerimaan();

        Livewire::actingAs($this->finance)
            ->test(ManajemenDana::class)
            ->call('openPenerimaanDetail', $record->id_penerimaan)
            ->call('tolakPenerimaan', $record->id_penerimaan)
            ->assertDispatched('laporan-toast', message: 'Penerimaan dana ditolak', type: 'success');

        $this->assertSame(KPenerimaanDana::STATUS_DITOLAK, $record->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'tolak_penerimaan_dana',
            'target_id' => $record->id_penerimaan,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->itHead->id_user,
            'judul_notifikasi' => 'Penerimaan Dana Ditolak',
            'related_type' => Notifikasi::RELATED_PENERIMAAN_DANA,
        ]);
    }

    public function test_direktur_cannot_process_penerimaan_and_modal_hides_actions(): void
    {
        Role::create(['id_role' => 'ROLE-DIR', 'nama_role' => 'direktur']);
        Karyawan::create([
            'id_karyawan' => 'KRY-DIR',
            'nama' => 'Direktur Utama',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Direktur Utama',
            'divisi_id_divisi' => 'DIV-FIN',
        ]);
        $direktur = User2::create([
            'id_user' => 'USR-DIR',
            'username' => 'direktur',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-DIR',
            'karyawan_id_karyawan' => 'KRY-DIR',
        ]);

        $record = $this->penerimaan('PDNDIR1');

        try {
            app(PenerimaanDanaService::class)->terima($record->id_penerimaan, $direktur);
            $this->fail('Direktur tidak boleh memproses penerimaan dana.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertSame(KPenerimaanDana::STATUS_MENUNGGU, $record->fresh()->status);

        Livewire::actingAs($direktur)
            ->test(ManajemenDana::class)
            ->call('openPenerimaanDetail', $record->id_penerimaan)
            ->assertSet('showPenerimaanDetail', true)
            ->assertSet('penerimaanDetail.bisa_diproses', false)
            ->assertDontSee('wire:click="terimaPenerimaan', false)
            ->assertDontSee('wire:click="tolakPenerimaan', false);
    }

    public function test_non_finance_cannot_process_and_stale_receipt_is_rejected(): void
    {
        $record = $this->penerimaan();

        try {
            app(PenerimaanDanaService::class)->terima($record->id_penerimaan, $this->itHead);
            $this->fail('Non-finance user should not be allowed to process a receipt.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        app(PenerimaanDanaService::class)->terima($record->id_penerimaan, $this->finance);

        $this->expectException(PermintaanSudahDiprosesException::class);
        $this->expectExceptionMessage('Penerimaan ini sudah diproses');

        app(PenerimaanDanaService::class)->tolak($record->id_penerimaan, $this->finance);
    }
}
