<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\KPenerimaanDana;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadivPenerimaanDanaUiTest extends TestCase
{
    use RefreshDatabase;

    private User2 $pubKadiv;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'Kadiv'],
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'Staff'],
        ]);

        Divisi::create(['id_divisi' => 'DIV-PB', 'kode_divisi' => 'PB', 'nama_divisi' => 'Publikasi Buku', 'status_aktif' => 'Aktif']);
        Divisi::create(['id_divisi' => 'DIV-IT', 'kode_divisi' => 'IT', 'nama_divisi' => 'Information Technology', 'status_aktif' => 'Aktif']);

        Karyawan::create([
            'id_karyawan' => 'KRY-PB',
            'nama' => 'Pub Lead',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Kadiv Publikasi Buku',
            'divisi_id_divisi' => 'DIV-PB',
        ]);

        $this->pubKadiv = User2::create([
            'id_user' => 'USR-PB',
            'username' => 'pub.lead',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-PB',
        ]);
    }

    public function test_penerimaan_dana_page_uses_finance_design_and_has_both_upload_fields(): void
    {
        $response = $this->actingAs($this->pubKadiv)->get('/kadiv/penerimaan-dana');

        $response->assertOk()
            ->assertSee('data-breadcrumb-current="Penerimaan Dana"', false)
            ->assertSee('Penerimaan Dana')
            ->assertSee('Publikasi Buku')
            ->assertSee('Total dana diterima bulan ini')
            ->assertSee('Jumlah penerimaan')
            ->assertSee('Berkas belum lengkap')
            ->assertSee('Form penerimaan dana baru')
            ->assertSee('name="invoice"', false)
            ->assertSee('name="bukti_transfer"', false)
            ->assertSee('Simpan penerimaan')
            ->assertSee('Lihat riwayat')
            ->assertSee('Keuangan Divisi')
            ->assertSee('bg-[#F4F7F9]', false)
            ->assertSee('rounded-lg p-2 bg-[#E3F1F7] text-[#146C94]', false);
    }

    public function test_kadiv_can_store_receipt_with_invoice_and_transfer_proof(): void
    {
        Storage::fake('private');

        $response = $this->actingAs($this->pubKadiv)->post('/kadiv/penerimaan-dana', [
            'judul_penerimaan' => 'Pembayaran cetak buku edisi 12',
            'sumber_dana' => 'Penjualan buku',
            'nominal_diterima' => 2500000,
            'tanggal_terima' => '2026-12-01',
            'keterangan' => 'Transfer dari mitra toko buku.',
            'invoice' => UploadedFile::fake()->create('invoice.pdf', 200, 'application/pdf'),
            'bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
        ]);

        $response->assertRedirect('/kadiv/penerimaan-dana/riwayat');

        $record = KPenerimaanDana::firstOrFail();

        $this->assertSame('DIV-PB', $record->divisi_id_divisi);
        $this->assertSame(KPenerimaanDana::STATUS_MENUNGGU, $record->status);
        $this->assertSame(2500000.0, $record->nominal_diterima);
        $this->assertNotNull($record->invoice);
        $this->assertNotNull($record->bukti_transfer);
        Storage::disk('private')->assertExists($record->invoice);
        Storage::disk('private')->assertExists($record->bukti_transfer);
    }

    public function test_attachments_may_be_completed_later(): void
    {
        Storage::fake('private');

        $this->actingAs($this->pubKadiv)->post('/kadiv/penerimaan-dana', [
            'judul_penerimaan' => 'Penerimaan tanpa berkas',
            'sumber_dana' => 'Kas perusahaan',
            'nominal_diterima' => 500000,
            'tanggal_terima' => '2026-12-02',
        ])->assertRedirect('/kadiv/penerimaan-dana/riwayat');

        $record = KPenerimaanDana::firstOrFail();
        $this->assertNull($record->invoice);
        $this->assertNull($record->bukti_transfer);

        $this->actingAs($this->pubKadiv)->post('/kadiv/penerimaan-dana/'.$record->id_penerimaan.'/berkas', [
            'invoice' => UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
        ])->assertRedirect('/kadiv/penerimaan-dana/riwayat');

        $record->refresh();
        $this->assertNotNull($record->invoice);
        Storage::disk('private')->assertExists($record->invoice);
    }

    public function test_riwayat_page_lists_receipt_and_file_links(): void
    {
        KPenerimaanDana::create([
            'id_penerimaan' => 'PDN00001',
            'nomor_penerimaan' => 'RCV26120001',
            'judul_penerimaan' => 'Penerimaan buku digital',
            'sumber_dana' => 'Penjualan e-book',
            'nominal_diterima' => 750000,
            'tanggal_terima' => '2026-12-03',
            'status' => KPenerimaanDana::STATUS_MENUNGGU,
            'invoice' => 'keuangan/penerimaan/invoice/invoice.pdf',
            'bukti_transfer' => 'keuangan/penerimaan/bukti-transfer/bukti.png',
            'divisi_id_divisi' => 'DIV-PB',
            'user_id_user' => $this->pubKadiv->id_user,
        ]);

        $response = $this->actingAs($this->pubKadiv)->get('/kadiv/penerimaan-dana/riwayat');

        $response->assertOk()
            ->assertSee('data-breadcrumb-current="Riwayat Penerimaan Dana"', false)
            ->assertSee('Penerimaan buku digital')
            ->assertSee('Penjualan e-book')
            ->assertSee('RCV26120001')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Lihat')
            ->assertSee('Lihat bukti')
            ->assertSee('Lengkapi berkas');
    }

    public function test_kadiv_cannot_update_receipt_from_another_division(): void
    {
        Storage::fake('private');

        Karyawan::create([
            'id_karyawan' => 'KRY-IT',
            'nama' => 'IT Lead',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Kadiv IT',
            'divisi_id_divisi' => 'DIV-IT',
        ]);

        $itKadiv = User2::create([
            'id_user' => 'USR-IT',
            'username' => 'it.lead',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-IT',
        ]);

        $record = KPenerimaanDana::create([
            'id_penerimaan' => 'PDN00002',
            'nomor_penerimaan' => 'RCV26120002',
            'judul_penerimaan' => 'Penerimaan divisi lain',
            'sumber_dana' => 'Kas',
            'nominal_diterima' => 100000,
            'tanggal_terima' => '2026-12-03',
            'status' => KPenerimaanDana::STATUS_MENUNGGU,
            'divisi_id_divisi' => 'DIV-PB',
            'user_id_user' => $this->pubKadiv->id_user,
        ]);

        $response = $this->actingAs($itKadiv)
            ->post('/kadiv/penerimaan-dana/'.$record->id_penerimaan.'/berkas', [
                'invoice' => UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
            ]);

        // Browser requests are redirected to the role dashboard instead of a raw 404.
        $response->assertRedirect(route('kadiv.dashboard'));
        $this->assertNull($record->fresh()->invoice);
    }
}
