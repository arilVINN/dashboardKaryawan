<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\KCatatanKeuanganPub;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadivCatatanKeuanganUiTest extends TestCase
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

    public function test_catatan_keuangan_page_renders_cards_and_both_tables(): void
    {
        $response = $this->actingAs($this->pubKadiv)->get('/kadiv/catatan-keuangan');

        $response->assertOk()
            ->assertSee('data-breadcrumb-current="Catatan Keuangan"', false)
            ->assertSee('Catatan Keuangan')
            ->assertSee('Nilai Deal Klien')
            ->assertSee('Uang Masuk ke Perusahaan')
            ->assertSee('Total Biaya Pihak Ketiga')
            ->assertSee('Estimasi Margin Bersih')
            ->assertSee('Data Klien / Penulis')
            ->assertSee('Data Pihak Ketiga')
            ->assertSee('Nama Penulis')
            ->assertSee('Judul Buku')
            ->assertSee('Harga Deal')
            ->assertSee('DP Kode Invoice')
            ->assertSee('Jumlah DP ke Perusahaan');

        $response->assertSee('Status Pelunasan')
            ->assertSee('Invoice Pelunasan')
            ->assertSee('Tanggal Pelunasan')
            ->assertSee('Nama Pihak Ketiga')
            ->assertSee('Kode Invoice Pihak ke-3')
            ->assertSee('Jumlah Pelunasan')
            ->assertSee('Bukti Pelunasan')
            ->assertSee('Tambah Data')
            ->assertSee('bg-[#CFE6F0]', false)
            ->assertSee('bg-[#B9E4DE]', false)
            ->assertSee('name="bukti_tf_dp"', false)
            ->assertSee('name="bukti_tf_pelunasan"', false)
            ->assertSee('name="bukti_dp_vendor"', false)
            ->assertSee('name="bukti_pelunasan_vendor"', false)
            ->assertSee('Keuangan Divisi')
            ->assertSee('Status Klien')
            ->assertSee('Status Pihak Ketiga')
            ->assertSee('Gratis')
            ->assertSee('Sebagian')
            ->assertSee('bg-[#F4F7F9]', false);
    }

    public function test_dashboard_cards_compute_deal_cash_cost_and_margin(): void
    {
        $this->createRecord('CKP00001', [
            'harga_deal' => 10000000,
            'jumlah_dp_masuk' => 4000000,
            'status_pelunasan' => KCatatanKeuanganPub::STATUS_LUNAS,
            'jumlah_dp_vendor' => 2000000,
            'jumlah_pelunasan_vendor' => 1000000,
            'status_pelunasan_vendor' => KCatatanKeuanganPub::STATUS_LUNAS,
        ]);

        $this->createRecord('CKP00002', [
            'harga_deal' => 5000000,
            'jumlah_dp_masuk' => 1000000,
            'status_pelunasan' => KCatatanKeuanganPub::STATUS_BELUM_LUNAS,
            'jumlah_dp_vendor' => 500000,
        ]);

        $response = $this->actingAs($this->pubKadiv)->get('/kadiv/catatan-keuangan');

        $response->assertOk()
            ->assertSee('Rp 15.000.000')   // nilai deal
            ->assertSee('Rp 11.000.000')   // DP 4jt + pelunasan 6jt + DP 1jt
            ->assertSee('Rp 3.500.000')    // biaya vendor
            ->assertSee('Rp 11.500.000');  // margin
    }

    public function test_status_dropdowns_filter_rows_and_cards(): void
    {
        $this->createRecord('CKP00007', [
            'harga_deal' => 10000000,
            'jumlah_dp_masuk' => 4000000,
            'status_pelunasan' => KCatatanKeuanganPub::STATUS_LUNAS,
            'jumlah_dp_vendor' => 2000000,
            'jumlah_pelunasan_vendor' => 1000000,
            'status_pelunasan_vendor' => KCatatanKeuanganPub::STATUS_SEBAGIAN,
        ]);

        $this->createRecord('CKP00008', [
            'harga_deal' => 5000000,
            'jumlah_dp_masuk' => 1000000,
            'status_pelunasan' => KCatatanKeuanganPub::STATUS_BELUM_LUNAS,
            'jumlah_dp_vendor' => 500000,
            'status_pelunasan_vendor' => KCatatanKeuanganPub::STATUS_BELUM_LUNAS,
        ]);

        $this->actingAs($this->pubKadiv)
            ->get('/kadiv/catatan-keuangan?status_klien=lunas')
            ->assertOk()
            ->assertSee('Penulis CKP00007')
            ->assertDontSee('Penulis CKP00008')
            ->assertSee('Rp 10.000.000');

        $this->actingAs($this->pubKadiv)
            ->get('/kadiv/catatan-keuangan?status_vendor=sebagian')
            ->assertOk()
            ->assertSee('Penulis CKP00007')
            ->assertDontSee('Penulis CKP00008');

        $this->actingAs($this->pubKadiv)
            ->get('/kadiv/catatan-keuangan?status_vendor=belum_lunas')
            ->assertOk()
            ->assertSee('Penulis CKP00008')
            ->assertDontSee('Penulis CKP00007');
    }

    public function test_validation_errors_preserve_form_input_and_edit_mode(): void
    {
        $record = $this->createRecord('CKP00009');

        $this->withSession(['_old_input' => [
            'form_mode' => 'create',
            'nama_penulis' => 'Nama Tersimpan',
            'judul_buku' => 'Judul Tersimpan',
            'harga_deal' => 5000000,
            'status_pelunasan' => 'dp',
            'status_pelunasan_vendor' => 'sebagian',
            'nama_pihak_ketiga' => 'Vendor Tersimpan',
        ]])->actingAs($this->pubKadiv)
            ->get('/kadiv/catatan-keuangan')
            ->assertOk()
            ->assertSee('value="Nama Tersimpan"', false)
            ->assertSee('value="Judul Tersimpan"', false)
            ->assertSee('value="5000000"', false)
            ->assertSee('value="Vendor Tersimpan"', false)
            ->assertSee('Tambah Data Catatan Keuangan');

        $this->withSession(['_old_input' => [
            'form_mode' => 'edit',
            'form_id' => $record->id_catatan,
            'nama_penulis' => 'Nama Edit',
        ]])->actingAs($this->pubKadiv)
            ->get('/kadiv/catatan-keuangan')
            ->assertOk()
            ->assertSee('Edit Data Catatan Keuangan')
            ->assertSee('value="Nama Edit"', false)
            ->assertSee('action="'.route('kadiv.catatanKeuangan.update', $record->id_catatan).'"', false);
    }

    public function test_kadiv_can_store_record_with_all_attachments(): void
    {
        Storage::fake('private');

        $response = $this->actingAs($this->pubKadiv)->post('/kadiv/catatan-keuangan', [
            'nama_penulis' => 'Ayu Lestari',
            'judul_buku' => 'Senja di Ujung Kota',
            'harga_deal' => 12000000,
            'dp_kode_invoice' => 'INV-DP-001',
            'jumlah_dp_masuk' => 4000000,
            'tanggal_dp' => '2026-12-01',
            'bukti_tf_dp' => UploadedFile::fake()->image('dp-klien.png'),
            'status_pelunasan' => 'belum_lunas',
            'nama_pihak_ketiga' => 'CV Cetak Cepat',
            'kode_invoice_vendor' => 'VND-001',
            'jumlah_dp_vendor' => 1500000,
            'tanggal_dp_vendor' => '2026-12-02',
            'bukti_dp_vendor' => UploadedFile::fake()->create('dp-vendor.pdf', 120, 'application/pdf'),
        ]);

        $response->assertRedirect('/kadiv/catatan-keuangan');

        $record = KCatatanKeuanganPub::firstOrFail();

        $this->assertSame('DIV-PB', $record->divisi_id_divisi);
        $this->assertSame(12000000.0, $record->harga_deal);
        $this->assertNotNull($record->bukti_tf_dp);
        $this->assertNotNull($record->bukti_dp_vendor);
        $this->assertNull($record->bukti_tf_pelunasan);
        Storage::disk('private')->assertExists($record->bukti_tf_dp);
        Storage::disk('private')->assertExists($record->bukti_dp_vendor);
    }

    public function test_kadiv_can_edit_record_and_replace_attachments(): void
    {
        Storage::fake('private');

        $oldFile = UploadedFile::fake()->image('lama.png')->store('keuangan/catatan-keuangan/bukti-dp-klien', 'private');

        $record = $this->createRecord('CKP00003', [
            'bukti_tf_dp' => $oldFile,
        ]);

        $this->actingAs($this->pubKadiv)->put('/kadiv/catatan-keuangan/'.$record->id_catatan, [
            'nama_penulis' => 'Ayu Lestari',
            'judul_buku' => 'Senja di Ujung Kota',
            'harga_deal' => 12000000,
            'jumlah_dp_masuk' => 4000000,
            'status_pelunasan' => 'lunas',
            'invoice_pelunasan' => 'INV-LNS-001',
            'tanggal_pelunasan' => '2026-12-05',
            'bukti_tf_pelunasan' => UploadedFile::fake()->image('pelunasan.png'),
            'bukti_tf_dp' => UploadedFile::fake()->image('baru.png'),
        ])->assertRedirect('/kadiv/catatan-keuangan');

        $record->refresh();

        $this->assertSame(KCatatanKeuanganPub::STATUS_LUNAS, $record->status_pelunasan);
        $this->assertSame('INV-LNS-001', $record->invoice_pelunasan);
        $this->assertNotNull($record->bukti_tf_pelunasan);
        $this->assertNotSame($oldFile, $record->bukti_tf_dp);
        Storage::disk('private')->assertMissing($oldFile);
        Storage::disk('private')->assertExists($record->bukti_tf_dp);
    }

    public function test_owner_can_view_private_attachment(): void
    {
        Storage::fake('private');

        $path = UploadedFile::fake()->image('bukti.png')
            ->store('keuangan/catatan-keuangan/bukti-dp-klien', 'private');

        $this->createRecord('CKP00005', ['bukti_tf_dp' => $path]);

        $this->actingAs($this->pubKadiv)
            ->get('/files/'.$path)
            ->assertOk();
    }

    public function test_kadiv_can_delete_record_and_its_attachments(): void
    {
        Storage::fake('private');

        $path = UploadedFile::fake()->image('bukti.png')
            ->store('keuangan/catatan-keuangan/bukti-dp-klien', 'private');

        $record = $this->createRecord('CKP00006', ['bukti_tf_dp' => $path]);

        $this->actingAs($this->pubKadiv)
            ->get('/kadiv/catatan-keuangan')
            ->assertSee('Hapus');

        $this->actingAs($this->pubKadiv)
            ->delete('/kadiv/catatan-keuangan/'.$record->id_catatan)
            ->assertRedirect('/kadiv/catatan-keuangan');

        $this->assertDatabaseMissing('kcatatan_keuangan_pub', ['id_catatan' => 'CKP00006']);
        Storage::disk('private')->assertMissing($path);
    }

    public function test_kadiv_cannot_edit_record_from_another_division(): void
    {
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

        $record = $this->createRecord('CKP00004');

        $this->actingAs($itKadiv)
            ->put('/kadiv/catatan-keuangan/'.$record->id_catatan, [
                'nama_penulis' => 'Diubah',
                'judul_buku' => 'Diubah',
                'harga_deal' => 1,
            ])
            ->assertRedirect(route('kadiv.dashboard'));

        $this->assertSame('Penulis CKP00004', $record->fresh()->nama_penulis);

        $this->actingAs($itKadiv)
            ->delete('/kadiv/catatan-keuangan/'.$record->id_catatan)
            ->assertRedirect(route('kadiv.dashboard'));

        $this->assertDatabaseHas('kcatatan_keuangan_pub', ['id_catatan' => 'CKP00004']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createRecord(string $id, array $overrides = []): KCatatanKeuanganPub
    {
        return KCatatanKeuanganPub::create(array_merge([
            'id_catatan' => $id,
            'nama_penulis' => 'Penulis '.$id,
            'judul_buku' => 'Buku '.$id,
            'harga_deal' => 1000000,
            'jumlah_dp_masuk' => 0,
            'status_pelunasan' => KCatatanKeuanganPub::STATUS_BELUM_LUNAS,
            'jumlah_dp_vendor' => 0,
            'status_pelunasan_vendor' => KCatatanKeuanganPub::STATUS_BELUM_LUNAS,
            'divisi_id_divisi' => 'DIV-PB',
            'user_id_user' => $this->pubKadiv->id_user,
        ], $overrides));
    }
}
