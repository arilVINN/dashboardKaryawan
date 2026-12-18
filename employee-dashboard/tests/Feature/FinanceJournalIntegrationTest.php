<?php

namespace Tests\Feature;

use App\Livewire\Finance\ArusKas;
use App\Livewire\Finance\JurnalUmumTable;
use App\Models\Divisi;
use App\Models\JurnalDivisi;
use App\Models\JurnalEntry;
use App\Models\JurnalLine;
use App\Models\Karyawan;
use App\Models\KPemasukan;
use App\Models\KPengeluaran;
use App\Models\Role;
use App\Models\User2;
use App\Services\Finance\JurnalEntryService;
use Database\Seeders\JurnalUmumSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceJournalIntegrationTest extends TestCase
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
        Divisi::create(['id_divisi' => 'DIV-PB', 'kode_divisi' => 'PB', 'nama_divisi' => 'Publikasi Buku', 'status_aktif' => 'Aktif']);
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

    private function catatKasMasuk(string $divisi, int $nominal, string $tanggal = '2026-11-12'): KPemasukan
    {
        $this->actingAs($this->finance)->post(route('kadiv.keuangan.pemasukan.store'), [
            'kategori_pemasukan' => 'Proyek',
            'nominal' => $nominal,
            'tanggal_masuk' => $tanggal,
            'keterangan' => 'Pembayaran proyek',
            'divisi_id_divisi' => $divisi,
        ])->assertRedirect();

        return KPemasukan::latest('id_kp')->firstOrFail();
    }

    public function test_auto_journal_has_mapped_division_and_back_link_to_source(): void
    {
        $masuk = $this->catatKasMasuk('DIV-PB', 1500000);

        $entry = JurnalEntry::firstOrFail();
        $d02 = JurnalDivisi::where('kode', 'D02')->firstOrFail();

        $this->assertSame($d02->id, $entry->jurnal_divisi_id);
        $this->assertTrue($entry->isLocked());
        $this->assertSame('DMIN001', $masuk->journalEntry?->ref_code);
        $this->assertTrue($masuk->journalEntry?->is($entry));

        // Divisi tanpa mapping (IT) falls back to PT Silindo (D01).
        $out = KPengeluaran::create([
            'id_kpengeluaran' => 'KO000001',
            'kode_pengeluaran' => 'OUT26110001',
            'nominal' => 250000,
            'tanggal_cair' => '2026-11-13',
            'metode_pembayaran' => 'Kas Kecil',
            'keterangan' => 'Operasional',
            'divisi_id_divisi' => 'DIV-IT',
            'user_id_user' => $this->finance->id_user,
        ]);

        $outEntry = app(JurnalEntryService::class)->createFromPengeluaran($out);
        $d01 = JurnalDivisi::where('kode', 'D01')->firstOrFail();

        $this->assertSame($d01->id, $outEntry->jurnal_divisi_id);
        $this->assertSame('DMOUT01', $out->fresh()->journalEntry?->ref_code);
    }

    public function test_duplicate_source_journal_is_blocked_by_database_constraint(): void
    {
        $masuk = $this->catatKasMasuk('DIV-PB', 50000);
        $entry = $masuk->journalEntry;

        $this->expectException(QueryException::class);

        JurnalEntry::create([
            'entry_date' => '2026-11-12',
            'ref_code' => 'DMIN-DUP',
            'source_type' => KPemasukan::class,
            'source_id' => (string) $masuk->id_kp,
            'created_by' => $this->finance->id_user,
        ]);
    }

    public function test_auto_journal_lines_are_locked_from_edit_and_delete(): void
    {
        $masuk = $this->catatKasMasuk('DIV-PB', 1500000);
        $line = JurnalLine::where('jurnal_entry_id', $masuk->journalEntry->id)->firstOrFail();

        Livewire::actingAs($this->finance)
            ->test(JurnalUmumTable::class)
            ->set('periode', '2026-11')
            ->assertSee('Terkunci')
            ->call('openLineEdit', $line->id)
            ->assertSet('editingLineId', null)
            ->assertSee('tidak dapat diubah')
            ->call('askDeleteLine', $line->id)
            ->assertSet('deletingLineId', null)
            ->assertSee('tidak dapat dihapus');

        $this->assertDatabaseHas('jurnal_lines', ['id' => $line->id]);

        // Direct service-level delete attempt also remains blocked by UI flow;
        // the entry still has its balanced pair intact.
        $this->assertSame(2, JurnalLine::where('jurnal_entry_id', $masuk->journalEntry->id)->count());
    }

    public function test_arus_kas_links_to_jurnal_and_ref_filter_narrows_entries(): void
    {
        $first = $this->catatKasMasuk('DIV-PB', 100000);
        $second = $this->catatKasMasuk('DIV-PB', 200000);

        $this->actingAs($this->finance)
            ->get('/kadiv/keuangan/arus-kas?periode=2026-11&tab=masuk')
            ->assertOk()
            ->assertSee('Jurnal DMIN001')
            ->assertSee('Jurnal DMIN002')
            ->assertSee('ref=DMIN001', false);

        $this->actingAs($this->finance)
            ->get('/kadiv/keuangan/jurnal-umum?periode=2026-11&ref=DMIN001')
            ->assertOk()
            ->assertSee('Ref:')
            ->assertSee('DMIN001')
            ->assertDontSee('DMIN002');

        Livewire::actingAs($this->finance)
            ->test(ArusKas::class, ['periode' => '2026-11'])
            ->call('openTransactionDetail', 'masuk', $first->id_kp)
            ->assertSet('transactionDetail.jurnal_ref', 'DMIN001');

        $this->assertNotSame(JurnalEntry::where('source_id', $first->id_kp)->value('id'), JurnalEntry::where('source_id', $second->id_kp)->value('id'));
    }
}
