<?php

namespace Tests\Feature\Workflow;

use App\Models\BookingRequest;
use App\Models\Karyawan;
use App\Models\KeuanganAldiv;
use App\Models\KLabaRugi;
use App\Models\KPermintDana;
use App\Models\Notifikasi;
use App\Models\Pesan;
use App\Models\SuratIzin;
use App\Services\BirthdayNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Asserts that each workflow notification reaches the correct user and that
 * its title/body/record link describe the record it was created for.
 */
class WorkflowNotificationAccuracyTest extends TestCase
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

    public function test_task_notifications_name_the_task_and_reach_only_the_right_people(): void
    {
        $judul = 'Implementasi Notifikasi Tugas';

        $create = $this->actingAs($this->kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
                'judul_tugas' => $judul,
                'deskripsi' => 'Menguji isi notifikasi tugas.',
                'deadline' => now()->addDays(7)->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        $id = $create->json('data.id_tugas');

        $assigned = $this->latestNotification($this->staff->id_user, 'Tugas Baru');
        $this->assertSame($judul, $assigned->isi_notif);
        $this->assertSame($id, $assigned->tugas_id_tugas);
        $this->assertNull($assigned->pesan_id_pesan);

        $this->assertSame(1, Notifikasi::where('judul_notifikasi', 'Tugas Baru')->count());

        $this->travel(1)->seconds();

        $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/tugas/{$id}/submit", [
                'catatan_karyawan' => 'Versi pertama.',
                'progress' => 100,
            ])
            ->assertOk();

        $submitted = $this->latestNotification($this->kadiv->id_user, 'Pengumpulan Tugas');
        $this->assertSame('Staff Satu mengumpulkan tugas "'.$judul.'".', $submitted->isi_notif);
        $this->assertSame($id, $submitted->tugas_id_tugas);

        // Only the kadiv of the assignee's division is told.
        $this->assertSame(0, Notifikasi::where('judul_notifikasi', 'Pengumpulan Tugas')
            ->where('user_id_user', '!=', $this->kadiv->id_user)
            ->count());

        // Kadiv asks for a revision.
        $this->actingAs($this->kadiv, 'sanctum')
            ->postJson("/api/kadiv/tugas/{$id}/review", [
                'status_review' => 'revisi',
                'catatan_revisi' => 'Tambahkan diagram alur.',
                'deadline' => now()->addDays(3)->format('Y-m-d\TH:i'),
            ])
            ->assertOk();

        $revisi = $this->latestNotification($this->staff->id_user, 'Revisi Tugas');
        $this->assertSame(
            'Tugas "'.$judul.'" mendapat revisi baru: Tambahkan diagram alur.',
            $revisi->isi_notif
        );
        $this->assertSame($id, $revisi->tugas_id_tugas);

        // Staff resubmits; the kadiv notification switches to the revision title.
        $this->travel(1)->seconds();

        $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/tugas/{$id}/submit", [
                'catatan_karyawan' => 'Versi revisi.',
                'progress' => 100,
            ])
            ->assertOk();

        $revisionSubmit = $this->latestNotification($this->kadiv->id_user, 'Pengumpulan Revisi');
        $this->assertSame(
            'Staff Satu mengirim revisi tugas "'.$judul.'".',
            $revisionSubmit->isi_notif
        );
        $this->assertSame($id, $revisionSubmit->tugas_id_tugas);

        // Kadiv ACCs; only the assignee is notified with the actor's name.
        $this->actingAs($this->kadiv, 'sanctum')
            ->postJson("/api/kadiv/tugas/{$id}/review", ['status_review' => 'acc'])
            ->assertOk();

        $accepted = $this->latestNotification($this->staff->id_user, 'Tugas Disetujui');
        $this->assertSame(
            'Tugas "'.$judul.'" telah disetujui oleh Kadiv IT.',
            $accepted->isi_notif
        );
        $this->assertSame($id, $accepted->tugas_id_tugas);
        $this->assertSame(1, Notifikasi::where('judul_notifikasi', 'Tugas Disetujui')->count());
    }

    public function test_surat_izin_approval_notifications_follow_the_chain_with_employee_details(): void
    {
        $this->submitStaffRequest();
        $surat = SuratIzin::firstOrFail();
        $judul = $surat->judul_surat;
        $jenis = $surat->jenis_izin;

        $kadivNotif = $this->latestNotification($this->kadiv->id_user, 'Surat Izin Menunggu Persetujuan');
        $this->assertSame(
            'Surat izin "'.$judul.'" ('.$jenis.') dari Staff Satu menunggu persetujuan Kepala Divisi.',
            $kadivNotif->isi_notif
        );
        $this->assertNull($kadivNotif->tugas_id_tugas);

        // HRD is not pinged before the kadiv stage is finished.
        $this->assertSame(0, Notifikasi::where('judul_notifikasi', 'Surat Izin Menunggu Persetujuan HRD')->count());
        // A kadiv from another division must not receive this request.
        $this->assertSame(0, Notifikasi::where('user_id_user', $this->financeKadiv->id_user)
            ->where('judul_notifikasi', 'Surat Izin Menunggu Persetujuan')
            ->count());

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), [
                'tanda_tangan' => UploadedFile::fake()->image('ttd-kadiv.png', 600, 200),
            ])
            ->assertRedirect();

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.suratIzin.acc', $surat))
            ->assertRedirect();

        $hrdNotif = $this->latestNotification($this->hrd->id_user, 'Surat Izin Menunggu Persetujuan HRD');
        $this->assertSame(
            'Surat izin "'.$judul.'" ('.$jenis.') dari Staff Satu telah disetujui Kepala Divisi '
                .'dan menunggu persetujuan HRD.',
            $hrdNotif->isi_notif
        );

        $this->actingAs($this->hrd)
            ->post(route('hrd.signature.upload'), [
                'tanda_tangan' => UploadedFile::fake()->image('ttd-hrd.png', 600, 200),
            ])
            ->assertRedirect();

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $surat))
            ->assertRedirect();

        $approved = $this->latestNotification($this->staff->id_user, 'Surat Izin Disetujui');
        $this->assertSame('Surat izin "'.$judul.'" disetujui oleh HRD Satu.', $approved->isi_notif);
        $this->assertNull($approved->tugas_id_tugas);

        // The kadiv is not sent the final employee-facing decision.
        $this->assertSame(0, Notifikasi::where('user_id_user', $this->kadiv->id_user)
            ->where('judul_notifikasi', 'Surat Izin Disetujui')
            ->count());
    }

    public function test_surat_izin_rejection_notifications_name_the_actor_and_status(): void
    {
        // Rejection by the kadiv.
        $this->submitStaffRequest();
        $kadivRejected = SuratIzin::firstOrFail();

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.suratIzin.tolak', $kadivRejected))
            ->assertRedirect();

        $kadivNotif = $this->latestNotification($this->staff->id_user, 'Surat Izin Ditolak');
        $this->assertSame(
            'Surat izin "'.$kadivRejected->judul_surat.'" ditolak oleh Kepala Divisi.',
            $kadivNotif->isi_notif
        );

        // Rejection by HRD after the kadiv stage.
        $this->travel(1)->seconds();
        $this->submitStaffRequest();
        $hrdRejected = SuratIzin::latest('created_at')->firstOrFail();
        $hrdRejected->update(['tahap' => 'hrd']);

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.tolak', $hrdRejected))
            ->assertRedirect();

        $hrdNotif = $this->latestNotification($this->staff->id_user, 'Surat Izin Ditolak');
        $this->assertSame(
            'Surat izin "'.$hrdRejected->judul_surat.'" ditolak oleh HRD Satu.',
            $hrdNotif->isi_notif
        );
        $this->assertSame(2, Notifikasi::where('user_id_user', $this->staff->id_user)
            ->where('judul_notifikasi', 'Surat Izin Ditolak')
            ->count());
    }

    public function test_booking_notifications_describe_the_slot_and_reach_the_right_party(): void
    {
        $tanggal = now()->addDay();
        $tanggalLabel = $tanggal->format('d M Y');

        $this->actingAs($this->staff)
            ->post(route('booking.store'), [
                'kategori' => 'Ruangan',
                'jenis' => 'Ruang Meeting',
                'tanggal' => $tanggal->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '10:00',
                'keperluan' => 'Rapat koordinasi.',
            ])
            ->assertRedirect();

        $booking = BookingRequest::firstOrFail();

        $hrdNotif = $this->latestNotification($this->hrd->id_user, 'Booking Masuk');
        $this->assertSame(
            'Booking Ruangan (Ruang Meeting) dari Staff Satu pada '.$tanggalLabel
                .', 09:00–10:00 menunggu persetujuan HRD.',
            $hrdNotif->isi_notif
        );

        $this->assertSame(0, Notifikasi::where('judul_notifikasi', 'Booking Masuk')
            ->where('user_id_user', '!=', $this->hrd->id_user)
            ->count());

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratBooking.acc', $booking))
            ->assertRedirect();

        $accepted = $this->latestNotification($this->staff->id_user, 'Booking Disetujui');
        $this->assertSame(
            'Booking Ruangan (Ruang Meeting) pada '.$tanggalLabel.', 09:00–10:00 disetujui oleh HRD Satu.',
            $accepted->isi_notif
        );

        // A stale decision must not create a second notification.
        $this->actingAs($this->hrd)
            ->post(route('hrd.suratBooking.tolak', $booking))
            ->assertStatus(409);

        $this->assertSame(1, Notifikasi::where('user_id_user', $this->staff->id_user)
            ->where('judul_notifikasi', 'Booking Disetujui')
            ->count());

        // Rejection uses the same identity fields with a "ditolak" body.
        $this->actingAs($this->staff)
            ->post(route('booking.store'), [
                'kategori' => 'Kendaraan',
                'jenis' => 'Mobil',
                'tanggal' => $tanggal->toDateString(),
                'jam_mulai' => '13:00',
                'jam_selesai' => '15:00',
                'keperluan' => 'Kunjungan klien.',
            ])
            ->assertRedirect();

        $rejectedBooking = BookingRequest::where('kategori', 'Kendaraan')
            ->where('jenis', 'Mobil')
            ->firstOrFail();

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratBooking.tolak', $rejectedBooking))
            ->assertRedirect();

        $rejected = $this->latestNotification($this->staff->id_user, 'Booking Ditolak');
        $this->assertSame(
            'Booking Kendaraan (Mobil) pada '.$tanggalLabel.', 13:00–15:00 ditolak oleh HRD Satu.',
            $rejected->isi_notif
        );
    }

    public function test_finance_request_and_disbursement_notifications_carry_the_request_identity(): void
    {
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.pengajuanDana.store'), [
                'judul_pengajuan' => 'Pengadaan Monitor',
                'keperluan' => 'Monitor tambahan untuk tim desain.',
                'waktu_tenggat' => now()->addDays(7)->toDateString(),
                'nominal_diajukan' => 7500000,
            ])
            ->assertRedirect();

        $permintaan = KPermintDana::firstOrFail();

        $baru = $this->latestNotification($this->financeKadiv->id_user, 'Pengajuan Dana Baru');
        $this->assertSame(
            'Pengajuan "'.$permintaan->judul_pengajuan.'" ('.$permintaan->nomor_pengajuan.') '
                .'dari Kadiv IT menunggu verifikasi Finance.',
            $baru->isi_notif
        );
        $this->assertSame(0, Notifikasi::where('judul_notifikasi', 'Pengajuan Dana Baru')
            ->where('user_id_user', '!=', $this->financeKadiv->id_user)
            ->count());

        Storage::fake('private');

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.permintaan.approve', $permintaan->id_kpd), [
                'catatan_finance' => 'Sesuai pagu.',
                'bukti_acc' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $disetujui = $this->latestNotification($this->kadiv->id_user, 'Permintaan Dana Disetujui');
        $this->assertSame(
            'Pengajuan "'.$permintaan->judul_pengajuan.'" ('.$permintaan->nomor_pengajuan.') '
                .'disetujui oleh Kadiv Finance. Catatan: Sesuai pagu.',
            $disetujui->isi_notif
        );

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.cairkan', $permintaan->id_kpd), [
                'tanggal_cair' => now()->toDateString(),
                'metode_pembayaran' => 'Transfer Bank',
            ])
            ->assertRedirect();

        $dicairkan = $this->latestNotification($this->kadiv->id_user, 'Dana Dicairkan');
        $this->assertSame(
            'Pengajuan "'.$permintaan->judul_pengajuan.'" ('.$permintaan->nomor_pengajuan.') '
                .'telah dicairkan oleh Kadiv Finance.',
            $dicairkan->isi_notif
        );

        // Rejection includes the mandatory Finance reason.
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.pengajuanDana.store'), [
                'judul_pengajuan' => 'Perjalanan Dinas',
                'keperluan' => 'Kunjungan klien luar kota.',
                'waktu_tenggat' => now()->addDays(7)->toDateString(),
                'nominal_diajukan' => 4000000,
            ])
            ->assertRedirect();

        $kedua = KPermintDana::where('judul_pengajuan', 'Perjalanan Dinas')->firstOrFail();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.permintaan.reject', $kedua->id_kpd), [
                'catatan_finance' => 'Anggaran perjalanan sudah habis.',
            ])
            ->assertRedirect();

        $ditolak = $this->latestNotification($this->kadiv->id_user, 'Permintaan Dana Ditolak');
        $this->assertSame(
            'Pengajuan "'.$kedua->judul_pengajuan.'" ('.$kedua->nomor_pengajuan.') '
                .'ditolak oleh Kadiv Finance. Alasan: Anggaran perjalanan sudah habis.',
            $ditolak->isi_notif
        );
    }

    public function test_pl_report_and_budget_notifications_include_period_amount_and_actor(): void
    {
        $periode = now()->format('Y-m');

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.store'), $this->reportPayload($periode, 1))
            ->assertRedirect();

        $laporan = KLabaRugi::firstOrFail();

        $baru = $this->latestNotification($this->financeKadiv->id_user, 'Laporan L/R Baru');
        $this->assertSame(
            'Laporan laba/rugi periode '.$periode.' minggu ke-1 dari Kadiv IT menunggu verifikasi Finance.',
            $baru->isi_notif
        );

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $laporan->id_klr), [
                'status_verifikasi' => 'disetujui',
                'catatan_verifikasi' => 'Sudah sesuai.',
            ])
            ->assertRedirect();

        $disetujui = $this->latestNotification($this->kadiv->id_user, 'Laporan L/R Disetujui');
        $this->assertSame(
            'Laporan laba/rugi periode '.$periode.' (minggu ke-1) disetujui oleh Kadiv Finance. '
                .'Catatan: Sudah sesuai.',
            $disetujui->isi_notif
        );

        // A second report can be sent back for revision with its note attached.
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.store'), $this->reportPayload($periode, 2))
            ->assertRedirect();

        $revisi = KLabaRugi::where('minggu_ke', 2)->firstOrFail();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $revisi->id_klr), [
                'status_verifikasi' => 'perlu_revisi',
                'catatan_verifikasi' => 'Lampiran belum lengkap.',
            ])
            ->assertRedirect();

        $perluRevisi = $this->latestNotification($this->kadiv->id_user, 'Laporan L/R Perlu Revisi');
        $this->assertSame(
            'Laporan laba/rugi periode '.$periode.' (minggu ke-2) memerlukan revisi oleh Kadiv Finance. '
                .'Catatan: Lampiran belum lengkap.',
            $perluRevisi->isi_notif
        );

        // Budget allocation notifications go to the division head.
        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.alokasi.store'), [
                'periode' => $periode,
                'nominal_alokasi' => 10000000,
                'keterangan' => 'Pagu awal.',
                'divisi_id_divisi' => 'DIV-IT',
            ])
            ->assertRedirect();

        $ditetapkan = $this->latestNotification($this->kadiv->id_user, 'Pagu Anggaran Ditetapkan');
        $this->assertSame(
            'Pagu anggaran divisi Teknologi Informasi periode '.$periode
                .' ditetapkan oleh Kadiv Finance menjadi Rp 10.000.000. Keterangan: Pagu awal.',
            $ditetapkan->isi_notif
        );

        $alokasi = KeuanganAldiv::firstOrFail();

        $this->actingAs($this->financeKadiv)
            ->put(route('kadiv.keuangan.alokasi.update', $alokasi->id_kad), [
                'nominal_alokasi' => 12500000,
                'keterangan' => 'Tambahan anggaran.',
            ])
            ->assertRedirect();

        $diperbarui = $this->latestNotification($this->kadiv->id_user, 'Pagu Anggaran Diperbarui');
        $this->assertSame(
            'Pagu anggaran divisi Teknologi Informasi periode '.$periode
                .' diperbarui oleh Kadiv Finance menjadi Rp 12.500.000. Keterangan: Tambahan anggaran.',
            $diperbarui->isi_notif
        );

        // Staff members do not receive budget notifications.
        $this->assertSame(0, Notifikasi::where('user_id_user', $this->staff->id_user)
            ->whereIn('judul_notifikasi', ['Pagu Anggaran Ditetapkan', 'Pagu Anggaran Diperbarui'])
            ->count());
    }

    public function test_message_notifications_link_the_conversation_and_respect_the_recipient(): void
    {
        $send = $this->actingAs($this->kadiv, 'sanctum')
            ->postJson('/api/kadiv/pesan', [
                'penerima_id_user' => $this->staff->id_user,
                'tipe' => 'pesan',
                'judul_pesan' => 'Rapat Koordinasi',
                'deskripsi' => 'Mohon hadir besok pagi.',
            ])
            ->assertCreated();

        $id = $send->json('data.id_pesan');

        $notif = $this->latestNotification($this->staff->id_user, 'Pesan Baru');
        $this->assertSame('Rapat Koordinasi', $notif->isi_notif);
        $this->assertSame($id, $notif->pesan_id_pesan);
        $this->assertNull($notif->tugas_id_tugas);

        // The sender is never notified about their own message.
        $this->assertSame(0, Notifikasi::where('user_id_user', $this->kadiv->id_user)
            ->where('pesan_id_pesan', $id)
            ->count());

        $reply = $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/pesan/{$id}/balas", [
                'deskripsi' => 'Baik, saya akan hadir.',
            ])
            ->assertCreated();

        $replyId = $reply->json('data.id_pesan');

        $replyNotif = $this->latestNotification($this->kadiv->id_user, 'Pesan Baru');
        $this->assertSame('Rapat Koordinasi', $replyNotif->isi_notif);
        $this->assertSame($replyId, $replyNotif->pesan_id_pesan);

        $this->assertSame(0, Notifikasi::where('user_id_user', $this->staff->id_user)
            ->where('pesan_id_pesan', $replyId)
            ->count());

        // A "surat" uses its own title while still linking the message.
        $surat = $this->actingAs($this->hrd, 'sanctum')
            ->postJson('/api/hrd/pesan', [
                'penerima_id_user' => $this->staff->id_user,
                'tipe' => 'surat',
                'judul_pesan' => 'Surat Keterangan Kerja',
                'deskripsi' => 'Terlampir surat keterangan kerja Anda.',
            ])
            ->assertCreated();

        $suratNotif = $this->latestNotification($this->staff->id_user, 'Surat Baru');
        $this->assertSame('Surat Keterangan Kerja', $suratNotif->isi_notif);
        $this->assertSame($surat->json('data.id_pesan'), $suratNotif->pesan_id_pesan);

        $this->assertSame(3, Pesan::count());
    }

    public function test_birthday_notification_names_employees_and_divisions_and_is_idempotent(): void
    {
        Karyawan::create([
            'id_karyawan' => 'KRY-BDAY',
            'nama' => 'Ulfa Berulang Tahun',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => now()->toDateString(),
            'tanggal_masuk' => '2025-01-01',
            'jabatan' => 'Staff IT',
            'divisi_id_divisi' => 'DIV-IT',
            'status_aktif' => 'Aktif',
            'aktif' => true,
        ]);

        $service = app(BirthdayNotificationService::class);

        $service->forUser($this->staff);
        $service->forUser($this->staff);

        $notif = $this->latestNotification($this->staff->id_user, 'Selamat Ulang Tahun!');
        $this->assertSame(
            'Hari ini Ulfa Berulang Tahun dari divisi Teknologi Informasi berulang tahun.',
            $notif->isi_notif
        );

        // updateOrCreate keeps one notification per user per day.
        $this->assertSame(1, Notifikasi::where('user_id_user', $this->staff->id_user)
            ->where('judul_notifikasi', 'Selamat Ulang Tahun!')
            ->count());

        // Collecting the birthday for one user does not notify others.
        $this->assertSame(0, Notifikasi::where('user_id_user', $this->financeKadiv->id_user)
            ->where('judul_notifikasi', 'Selamat Ulang Tahun!')
            ->count());
    }

    /**
     * Submit a standard "Sakit" request as the staff actor.
     */
    private function submitStaffRequest(): void
    {
        $this->actingAs($this->staff)
            ->post(route('staff.suratIzin.store'), [
                'tanggal_pengajuan' => now()->toDateString(),
                'keperluan' => 'Pribadi',
                'jenis_pengajuan' => 'Sakit',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->toDateString(),
                'keterangan' => 'Demam',
            ])
            ->assertRedirect();
    }

    private function reportPayload(string $periode, int $minggu): array
    {
        return [
            'periode' => $periode,
            'minggu_ke' => $minggu,
            'tanggal_mulai' => now()->startOfWeek()->toDateString(),
            'tanggal_selesai' => now()->endOfWeek()->toDateString(),
            'pendapatan_operasional' => 5000000,
            'pendapatan_non_operasional' => 500000,
            'beban_operasional' => 2000000,
            'beban_non_operasional' => 250000,
            'bukti_laporan' => UploadedFile::fake()->create('laporan-'.$minggu.'.pdf', 100, 'application/pdf'),
            'catatan' => 'Laporan minggu ke-'.$minggu.'.',
        ];
    }

    private function latestNotification(string $userId, string $title): Notifikasi
    {
        return Notifikasi::query()
            ->where('user_id_user', $userId)
            ->where('judul_notifikasi', $title)
            ->latest('created_at')
            ->latest('id_notifikasi')
            ->firstOrFail();
    }
}
