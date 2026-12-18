<?php

namespace Tests\Feature;

use App\Livewire\Finance\JurnalUmumTable;
use App\Models\CoaAkun;
use App\Models\Divisi;
use App\Models\JurnalEntry;
use App\Models\Karyawan;
use App\Models\KeuanganAkunMapping;
use App\Models\KPemasukan;
use App\Models\Role;
use App\Models\User2;
use Database\Seeders\JurnalUmumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceAkunMappingTest extends TestCase
{
    use RefreshDatabase;

    private User2 $finance;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'kadiv'],
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'staff'],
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

        $this->seed(JurnalUmumSeeder::class);
    }

    private function catatKasMasuk(string $kategori): KPemasukan
    {
        $this->actingAs($this->finance)->post(route('kadiv.keuangan.pemasukan.store'), [
            'kategori_pemasukan' => $kategori,
            'nominal' => 100000,
            'tanggal_masuk' => '2026-11-12',
            'keterangan' => 'Test '.$kategori,
            'divisi_id_divisi' => 'DIV-IT',
        ])->assertRedirect();

        return KPemasukan::orderByDesc('id_kp')->firstOrFail();
    }

    public function test_default_mapping_uses_the_right_credit_account_per_category(): void
    {
        $expected = [
            'Proyek' => '4100',
            'Layanan / Jasa' => '4110',
            'Suntikan Modal' => '3210',
            'Investasi' => '7300',
            'Lain-lain' => '7500',
        ];

        $this->assertSame(count($expected), KeuanganAkunMapping::pemasukan()->count());

        foreach ($expected as $kategori => $kodeKredit) {
            $masuk = $this->catatKasMasuk($kategori);
            $entry = JurnalEntry::with('lines.account')
                ->where('source_type', KPemasukan::class)
                ->where('source_id', $masuk->id_kp)
                ->firstOrFail();

            $debit = $entry->lines->first(fn ($line) => $line->debit > 0);
            $kredit = $entry->lines->first(fn ($line) => $line->credit > 0);

            $this->assertSame('1110', $debit->account->kode, 'Kategori '.$kategori.' debit harus Kas');
            $this->assertSame($kodeKredit, $kredit->account->kode, 'Kategori '.$kategori.' kredit salah');
            $this->assertSame(100000, $debit->debit);
            $this->assertSame(100000, $kredit->credit);
        }
    }

    public function test_finance_can_update_mapping_and_next_transaction_uses_it(): void
    {
        $newCredit = CoaAkun::where('kode', '4102')->firstOrFail();

        Livewire::actingAs($this->finance)
            ->test(JurnalUmumTable::class)
            ->call('openMappingModal')
            ->assertSet('showMappingModal', true)
            ->assertSee('Mapping akun kas masuk')
            ->assertSee('Proyek')
            ->set('mappingRows.0.akun_kredit_id', (string) $newCredit->id)
            ->call('saveMapping')
            ->assertSet('showMappingModal', false)
            ->assertSee('Mapping akun kas masuk berhasil disimpan.');

        $this->assertDatabaseHas('keuangan_akun_mappings', [
            'jenis' => KeuanganAkunMapping::JENIS_PEMASUKAN,
            'kategori' => 'Proyek',
            'akun_kredit_id' => $newCredit->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id_user' => $this->finance->id_user,
            'aksi' => 'mapping_akun_kas_masuk_diubah',
            'target_tipe' => 'keuangan_akun_mapping',
        ]);

        $masuk = $this->catatKasMasuk('Proyek');
        $entry = JurnalEntry::with('lines.account')
            ->where('source_type', KPemasukan::class)
            ->where('source_id', $masuk->id_kp)
            ->firstOrFail();

        $this->assertSame('4102', $entry->lines->first(fn ($line) => $line->credit > 0)->account->kode);
    }

    public function test_mapping_rejects_same_debit_and_credit_account(): void
    {
        $kas = CoaAkun::where('kode', '1110')->firstOrFail();

        Livewire::actingAs($this->finance)
            ->test(JurnalUmumTable::class)
            ->call('openMappingModal')
            ->set('mappingRows.0.akun_kredit_id', (string) $kas->id)
            ->call('saveMapping')
            ->assertHasErrors('mappingRows.0.akun_kredit_id')
            ->assertSet('showMappingModal', true);

        $mapping = KeuanganAkunMapping::pemasukan()->where('kategori', 'Proyek')->firstOrFail();
        $this->assertSame('4100', $mapping->creditAccount->kode);
    }

    public function test_mapping_rejects_inactive_account(): void
    {
        $inactive = CoaAkun::where('kode', '4100')->firstOrFail();
        $inactive->update(['aktif' => false]);

        Livewire::actingAs($this->finance)
            ->test(JurnalUmumTable::class)
            ->call('openMappingModal')
            ->set('mappingRows.0.akun_kredit_id', (string) $inactive->id)
            ->call('saveMapping')
            ->assertSet('feedbackType', 'error')
            ->assertSet('showMappingModal', true);

        $this->assertSame('4100', KeuanganAkunMapping::pemasukan()
            ->where('kategori', 'Proyek')->firstOrFail()->creditAccount->kode);
    }

    public function test_save_mapping_rejects_unknown_category(): void
    {
        Livewire::actingAs($this->finance)
            ->test(JurnalUmumTable::class)
            ->call('openMappingModal')
            ->set('mappingRows.0.kategori', 'Kategori Palsu')
            ->call('saveMapping')
            ->assertHasErrors('mappingRows.0.kategori');

        $this->assertDatabaseMissing('keuangan_akun_mappings', ['kategori' => 'Kategori Palsu']);
    }

    public function test_direktur_is_read_only_for_jurnal_and_mapping(): void
    {
        Role::insert(['id_role' => 'ROLE-DIR', 'nama_role' => 'direktur']);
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

        $this->assertTrue($direktur->can('viewAny', JurnalEntry::class));
        $this->assertFalse($direktur->can('create', JurnalEntry::class));
        $this->assertFalse($direktur->can('update', JurnalEntry::class));
        $this->assertFalse($direktur->can('delete', JurnalEntry::class));

        Livewire::actingAs($direktur)
            ->test(JurnalUmumTable::class)
            ->assertDontSee('Mapping akun');

        Livewire::actingAs($direktur)
            ->test(JurnalUmumTable::class)
            ->call('openMappingModal')
            ->assertForbidden()
            ->assertSet('showMappingModal', false);
    }
}
