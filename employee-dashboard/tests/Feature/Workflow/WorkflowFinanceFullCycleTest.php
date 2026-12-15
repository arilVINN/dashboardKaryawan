<?php

namespace Tests\Feature\Workflow;

use App\Models\JurnalEntry;
use App\Models\JurnalLine;
use App\Models\KLabaRugi;
use App\Models\KPengeluaran;
use App\Models\KPermintDana;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Simulates the finance chain:
 * division kadiv requests funds -> Finance approves -> cash is disbursed and
 * journaled -> division submits a P/L report -> Finance verifies it.
 */
class WorkflowFinanceFullCycleTest extends TestCase
{
    use RefreshDatabase;
    use WorkflowSetup;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->setUpWorkflowActors();
    }

    public function test_funds_are_requested_approved_disbursed_and_journaled(): void
    {
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.pengajuanDana.store'), [
                'judul_pengajuan' => 'Pengadaan Laptop Tim IT',
                'keperluan' => 'Pembelian dua unit laptop untuk tim developer.',
                'waktu_tenggat' => now()->addDays(7)->toDateString(),
                'nominal_diajukan' => 15000000,
            ])
            ->assertRedirect(route('kadiv.pengajuanDana.riwayat'))
            ->assertSessionHas('success');

        $permintaan = KPermintDana::firstOrFail();

        $this->assertSame(KPermintDana::STATUS_MENUNGGU, $permintaan->status);
        $this->assertSame('DIV-IT', $permintaan->divisi_id_divisi);
        $this->assertSame($this->kadiv->id_user, $permintaan->user_id_user);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->financeKadiv->id_user,
            'judul_notifikasi' => 'Pengajuan Dana Baru',
        ]);

        // Finance sees the request in its inbox.
        $this->actingAs($this->financeKadiv)
            ->get(route('kadiv.keuangan.permintaan'))
            ->assertOk()
            ->assertSee('Pengadaan Laptop Tim IT');

        // A non-Finance kadiv cannot open the Finance approval screen.
        $this->actingAs($this->kadiv)
            ->get(route('kadiv.keuangan.permintaan'))
            ->assertRedirect(route('kadiv.dashboard'));

        // Finance approves the request.
        Storage::fake('private');
        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.permintaan.approve', $permintaan->id_kpd), [
                'catatan_finance' => 'Sesuai pagu anggaran IT.',
                'bukti_acc' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $permintaan->refresh();
        $this->assertSame(KPermintDana::STATUS_DISETUJUI, $permintaan->status);
        $this->assertSame($this->financeKadiv->id_user, $permintaan->disetujui_oleh_id_user);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->kadiv->id_user,
            'judul_notifikasi' => 'Permintaan Dana Disetujui',
        ]);

        // Finance disburses the approved funds.
        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.cairkan', $permintaan->id_kpd), [
                'tanggal_cair' => now()->toDateString(),
                'metode_pembayaran' => 'Transfer Bank',
                'keterangan' => 'Transfer ke rekening vendor.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $permintaan->refresh();
        $this->assertSame(KPermintDana::STATUS_DICAIRKAN, $permintaan->status);

        $pengeluaran = KPengeluaran::where('kpd_id_kpd', $permintaan->id_kpd)->firstOrFail();
        $this->assertSame(15000000.0, (float) $pengeluaran->nominal);
        $this->assertSame('DIV-IT', $pengeluaran->divisi_id_divisi);

        // Disbursement is journaled (debit beban = credit kas).
        $entry = JurnalEntry::where('source_type', KPengeluaran::class)
            ->where('source_id', $pengeluaran->id_kpengeluaran)
            ->firstOrFail();

        $this->assertSame(2, $entry->lines()->count());
        $this->assertSame(15000000, (int) JurnalLine::where('jurnal_entry_id', $entry->id)->sum('debit'));
        $this->assertSame(15000000, (int) JurnalLine::where('jurnal_entry_id', $entry->id)->sum('credit'));

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->kadiv->id_user,
            'judul_notifikasi' => 'Dana Dicairkan',
        ]);
    }

    public function test_finance_can_reject_a_request_with_a_reason(): void
    {
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.pengajuanDana.store'), [
                'judul_pengajuan' => 'Perjalanan Dinas Luar Kota',
                'keperluan' => 'Kunjungan klien.',
                'waktu_tenggat' => now()->addDays(7)->toDateString(),
                'nominal_diajukan' => 4000000,
            ])
            ->assertRedirect();

        $permintaan = KPermintDana::firstOrFail();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.permintaan.reject', $permintaan->id_kpd), [
                'catatan_finance' => 'Anggaran perjalanan dinas periode ini sudah habis.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $permintaan->refresh();
        $this->assertSame(KPermintDana::STATUS_DITOLAK, $permintaan->status);
        $this->assertSame('Anggaran perjalanan dinas periode ini sudah habis.', $permintaan->catatan_finance);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->kadiv->id_user,
            'judul_notifikasi' => 'Permintaan Dana Ditolak',
        ]);

        // Rejected requests can no longer be disbursed.
        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.cairkan', $permintaan->id_kpd), [
                'tanggal_cair' => now()->toDateString(),
                'metode_pembayaran' => 'Transfer Bank',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, KPengeluaran::count());
    }

    public function test_division_pl_report_is_submitted_and_verified_by_finance(): void
    {
        $periode = now()->format('Y-m');

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.store'), [
                'periode' => $periode,
                'minggu_ke' => 1,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 5000000,
                'pendapatan_non_operasional' => 500000,
                'beban_operasional' => 2000000,
                'beban_non_operasional' => 250000,
                'bukti_laporan' => UploadedFile::fake()->create('laporan-mingguan.pdf', 120, 'application/pdf'),
                'catatan' => 'Laporan minggu pertama.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $laporan = KLabaRugi::firstOrFail();

        $this->assertSame(KLabaRugi::STATUS_MENUNGGU, $laporan->status_verifikasi);
        $this->assertSame(5500000.0, (float) $laporan->total_pendapatan);
        $this->assertSame(2250000.0, (float) $laporan->total_pengeluaran);
        $this->assertSame(3250000.0, (float) $laporan->laba_bersih);
        Storage::disk('private')->assertExists($laporan->bukti_laporan);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->financeKadiv->id_user,
            'judul_notifikasi' => 'Laporan L/R Baru',
        ]);

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $laporan->id_klr), [
                'status_verifikasi' => 'disetujui',
                'catatan_verifikasi' => 'Laporan sudah sesuai.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $laporan->refresh();
        $this->assertSame(KLabaRugi::STATUS_DISETUJUI, $laporan->status_verifikasi);
        $this->assertSame($this->financeKadiv->id_user, $laporan->diverifikasi_oleh_id_user);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->kadiv->id_user,
            'judul_notifikasi' => 'Laporan L/R Disetujui',
        ]);

        // A verified report cannot be verified twice.
        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $laporan->id_klr), [
                'status_verifikasi' => 'perlu_revisi',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(
            KLabaRugi::STATUS_DISETUJUI,
            $laporan->fresh()->status_verifikasi
        );
    }

    public function test_revision_loop_resubmits_the_same_pl_report_and_preserves_or_replaces_its_file(): void
    {
        $periode = now()->format('Y-m');

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.store'), [
                'periode' => $periode,
                'minggu_ke' => 2,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 5000000,
                'pendapatan_non_operasional' => 0,
                'beban_operasional' => 2000000,
                'beban_non_operasional' => 0,
                'bukti_laporan' => UploadedFile::fake()->create('laporan-awal.pdf', 100, 'application/pdf'),
                'catatan' => 'Versi awal.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $laporan = KLabaRugi::firstOrFail();
        $originalFile = $laporan->bukti_laporan;

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $laporan->id_klr), [
                'status_verifikasi' => 'perlu_revisi',
                'catatan_verifikasi' => 'Lengkapi angka beban.',
            ])
            ->assertRedirect();

        $this->assertSame(KLabaRugi::STATUS_PERLU_REVISI, $laporan->fresh()->status_verifikasi);

        // First revision keeps the old proof file when no new upload is sent.
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.revisi', $laporan), [
                'periode' => $periode,
                'minggu_ke' => 2,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 6000000,
                'pendapatan_non_operasional' => 0,
                'beban_operasional' => 2500000,
                'beban_non_operasional' => 0,
                'catatan' => 'Revisi pertama.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $laporan->refresh();
        $this->assertSame(KLabaRugi::STATUS_MENUNGGU, $laporan->status_verifikasi);
        $this->assertSame(6000000.0, (float) $laporan->total_pendapatan);
        $this->assertSame(3500000.0, (float) $laporan->laba_bersih);
        $this->assertSame($originalFile, $laporan->bukti_laporan);
        $this->assertNull($laporan->catatan_verifikasi);
        $this->assertNull($laporan->diverifikasi_oleh_id_user);
        Storage::disk('private')->assertExists($originalFile);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->financeKadiv->id_user,
            'judul_notifikasi' => 'Laporan L/R Revisi',
        ]);

        // A second revision while already waiting is rejected.
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.revisi', $laporan), [
                'periode' => $periode,
                'minggu_ke' => 2,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 1,
                'beban_operasional' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(6000000.0, (float) $laporan->fresh()->total_pendapatan);

        // Finance requests another revision; resubmitting with a new file replaces it.
        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $laporan->id_klr), [
                'status_verifikasi' => 'perlu_revisi',
                'catatan_verifikasi' => 'Ganti bukti.',
            ])
            ->assertRedirect();

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.revisi', $laporan), [
                'periode' => $periode,
                'minggu_ke' => 2,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 7000000,
                'pendapatan_non_operasional' => 0,
                'beban_operasional' => 2500000,
                'beban_non_operasional' => 0,
                'bukti_laporan' => UploadedFile::fake()->create('laporan-revisi.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $laporan->refresh();
        $this->assertSame(KLabaRugi::STATUS_MENUNGGU, $laporan->status_verifikasi);
        $this->assertNotSame($originalFile, $laporan->bukti_laporan);
        Storage::disk('private')->assertMissing($originalFile);
        Storage::disk('private')->assertExists($laporan->bukti_laporan);
    }

    public function test_staff_with_finance_access_can_submit_and_resubmit_pl_reports(): void
    {
        $this->staff->karyawan->update(['finance_access' => true]);
        $periode = now()->format('Y-m');

        $this->actingAs($this->staff)
            ->post(route('staff.laporanLabaRugi.store'), [
                'periode' => $periode,
                'minggu_ke' => 3,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 4000000,
                'pendapatan_non_operasional' => 0,
                'beban_operasional' => 1500000,
                'beban_non_operasional' => 0,
                'bukti_laporan' => UploadedFile::fake()->create('laporan-staff.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $laporan = KLabaRugi::where('minggu_ke', 3)->firstOrFail();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $laporan->id_klr), [
                'status_verifikasi' => 'perlu_revisi',
                'catatan_verifikasi' => 'Perbaiki angka.',
            ])
            ->assertRedirect();

        $this->actingAs($this->staff)
            ->post(route('staff.laporanLabaRugi.revisi', $laporan), [
                'periode' => $periode,
                'minggu_ke' => 3,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 4500000,
                'pendapatan_non_operasional' => 0,
                'beban_operasional' => 1500000,
                'beban_non_operasional' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $laporan->refresh();
        $this->assertSame(KLabaRugi::STATUS_MENUNGGU, $laporan->status_verifikasi);
        $this->assertSame(4500000.0, (float) $laporan->total_pendapatan);
    }
}
