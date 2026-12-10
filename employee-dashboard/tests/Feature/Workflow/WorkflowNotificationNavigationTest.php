<?php

namespace Tests\Feature\Workflow;

use App\Models\BookingRequest;
use App\Models\KLabaRugi;
use App\Models\KPermintDana;
use App\Models\Notifikasi;
use App\Models\SuratIzin;
use App\Models\SuratPeringatan;
use App\Models\Tugas;
use App\Models\User2;
use Database\Seeders\DummyNotificationNavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Verifies that every notification type resolves to a working, record-aware
 * URL for the recipient's role, and that the dummy navigation data can be
 * created repeatedly.
 */
class WorkflowNotificationNavigationTest extends TestCase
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

    public function test_task_message_and_surat_links_open_the_linked_record(): void
    {
        $create = $this->actingAs($this->kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
                'judul_tugas' => 'Navigasi Tugas',
                'deskripsi' => 'Cek URL notifikasi tugas.',
                'deadline' => now()->addDays(5)->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        $taskId = $create->json('data.id_tugas');

        $assigned = $this->latestNotification($this->staff->id_user, 'Tugas Baru');
        $this->assertSame(route('tugas.detail', $taskId), $assigned->urlFor($this->staff));
        $this->actingAs($this->staff)->get($assigned->urlFor($this->staff))->assertOk();

        $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/tugas/{$taskId}/submit", [
                'catatan_karyawan' => 'Siap direview.',
                'progress' => 100,
            ])
            ->assertOk();

        $submitted = $this->latestNotification($this->kadiv->id_user, 'Pengumpulan Tugas');
        $this->assertSame(route('kadiv.detailTugas.show', $taskId), $submitted->urlFor($this->kadiv));
        $this->actingAs($this->kadiv)->get($submitted->urlFor($this->kadiv))->assertOk();

        $send = $this->actingAs($this->kadiv, 'sanctum')
            ->postJson('/api/kadiv/pesan', [
                'penerima_id_user' => $this->staff->id_user,
                'tipe' => 'pesan',
                'judul_pesan' => 'Navigasi Pesan',
                'deskripsi' => 'Cek URL notifikasi pesan.',
            ])
            ->assertCreated();

        $messageId = $send->json('data.id_pesan');
        $messageNotif = $this->latestNotification($this->staff->id_user, 'Pesan Baru');
        $this->assertSame(route('pesan.show', $messageId), $messageNotif->urlFor($this->staff));
        $this->actingAs($this->staff)->get($messageNotif->urlFor($this->staff))->assertOk();

        $reply = $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/pesan/{$messageId}/balas", ['deskripsi' => 'Balasan navigasi.'])
            ->assertCreated();

        $replyId = $reply->json('data.id_pesan');
        $replyNotif = $this->latestNotification($this->kadiv->id_user, 'Pesan Baru');
        $this->assertSame(route('kadiv.pesan.show', $replyId), $replyNotif->urlFor($this->kadiv));
        $this->actingAs($this->kadiv)->get($replyNotif->urlFor($this->kadiv))->assertOk();

        $this->submitStaffRequest();
        $surat = SuratIzin::firstOrFail();

        $kadivSurat = $this->latestNotification($this->kadiv->id_user, 'Surat Izin Menunggu Persetujuan');
        $this->assertSame(route('kadiv.suratIzin'), $kadivSurat->urlFor($this->kadiv));
        $this->actingAs($this->kadiv)->get($kadivSurat->urlFor($this->kadiv))->assertOk();

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), [
                'tanda_tangan' => UploadedFile::fake()->image('ttd-kadiv.png', 600, 200),
            ])
            ->assertRedirect();
        $this->actingAs($this->kadiv)->post(route('kadiv.suratIzin.acc', $surat))->assertRedirect();

        $hrdSurat = $this->latestNotification($this->hrd->id_user, 'Surat Izin Menunggu Persetujuan HRD');
        $this->assertSame(route('hrd.suratIzin'), $hrdSurat->urlFor($this->hrd));
        $this->actingAs($this->hrd)->get($hrdSurat->urlFor($this->hrd))->assertOk();

        $this->actingAs($this->hrd)
            ->post(route('hrd.signature.upload'), [
                'tanda_tangan' => UploadedFile::fake()->image('ttd-hrd.png', 600, 200),
            ])
            ->assertRedirect();
        $this->actingAs($this->hrd)->post(route('hrd.suratIzin.acc', $surat))->assertRedirect();

        $staffSurat = $this->latestNotification($this->staff->id_user, 'Surat Izin Disetujui');
        $this->assertSame(route('staff.suratIzin'), $staffSurat->urlFor($this->staff));
        $this->actingAs($this->staff)->get($staffSurat->urlFor($this->staff))->assertOk();
    }

    public function test_booking_finance_budget_and_sp_links_target_the_right_pages(): void
    {
        $this->actingAs($this->staff)
            ->post(route('booking.store'), [
                'kategori' => 'Ruangan',
                'jenis' => 'Ruang Meeting',
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '10:00',
                'keperluan' => 'Navigasi booking.',
            ])
            ->assertRedirect();

        $booking = BookingRequest::firstOrFail();

        $hrdBooking = $this->latestNotification($this->hrd->id_user, 'Booking Masuk');
        $this->assertSame(route('hrd.suratBooking'), $hrdBooking->urlFor($this->hrd));
        $this->actingAs($this->hrd)->get($hrdBooking->urlFor($this->hrd))->assertOk();

        $this->actingAs($this->hrd)->post(route('hrd.suratBooking.acc', $booking))->assertRedirect();

        $staffBooking = $this->latestNotification($this->staff->id_user, 'Booking Disetujui');
        $this->assertSame(route('pesan'), $staffBooking->urlFor($this->staff));
        $this->actingAs($this->staff)->get($staffBooking->urlFor($this->staff))->assertOk();

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.pengajuanDana.store'), [
                'judul_pengajuan' => 'Navigasi Dana',
                'keperluan' => 'Cek URL notifikasi dana.',
                'waktu_tenggat' => now()->addDays(7)->toDateString(),
                'nominal_diajukan' => 2500000,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $permintaan = KPermintDana::firstOrFail();

        $financeDana = $this->latestNotification($this->financeKadiv->id_user, 'Pengajuan Dana Baru');
        $expected = route('kadiv.keuangan.permintaan.show', $permintaan->id_kpd);
        $this->assertSame($expected, $financeDana->urlFor($this->financeKadiv));
        $this->actingAs($this->financeKadiv)->get($expected)->assertOk();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.permintaan.approve', $permintaan->id_kpd), [
                'bukti_acc' => UploadedFile::fake()->create('bukti-acc.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $kadivApproved = $this->latestNotification($this->kadiv->id_user, 'Permintaan Dana Disetujui');
        $this->assertSame(route('kadiv.pengajuanDana.riwayat'), $kadivApproved->urlFor($this->kadiv));
        $this->actingAs($this->kadiv)->get($kadivApproved->urlFor($this->kadiv))->assertOk();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.cairkan', $permintaan->id_kpd), [
                'tanggal_cair' => now()->toDateString(),
                'metode_pembayaran' => 'Transfer Bank',
            ])
            ->assertRedirect();

        $kadivDisbursed = $this->latestNotification($this->kadiv->id_user, 'Dana Dicairkan');
        $this->assertSame(route('kadiv.pengajuanDana.riwayat'), $kadivDisbursed->urlFor($this->kadiv));

        $periode = now()->format('Y-m');
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.laporanLabaRugi.store'), [
                'periode' => $periode,
                'minggu_ke' => 1,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'pendapatan_operasional' => 5000000,
                'pendapatan_non_operasional' => 0,
                'beban_operasional' => 1000000,
                'beban_non_operasional' => 0,
                'bukti_laporan' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $laporan = KLabaRugi::firstOrFail();

        $financeLaporan = $this->latestNotification($this->financeKadiv->id_user, 'Laporan L/R Baru');
        $this->assertSame(route('kadiv.keuangan.laporan'), $financeLaporan->urlFor($this->financeKadiv));
        $this->actingAs($this->financeKadiv)->get($financeLaporan->urlFor($this->financeKadiv))->assertOk();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.laporan.verifikasi', $laporan->id_klr), [
                'status_verifikasi' => 'disetujui',
            ])
            ->assertRedirect();

        $kadivLaporan = $this->latestNotification($this->kadiv->id_user, 'Laporan L/R Disetujui');
        $this->assertSame(route('kadiv.laporanLabaRugi'), $kadivLaporan->urlFor($this->kadiv));
        $this->actingAs($this->kadiv)->get($kadivLaporan->urlFor($this->kadiv))->assertOk();

        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.keuangan.alokasi.store'), [
                'periode' => $periode,
                'nominal_alokasi' => 15000000,
                'keterangan' => 'Pagu navigasi.',
                'divisi_id_divisi' => 'DIV-IT',
            ])
            ->assertRedirect();

        $pagu = $this->latestNotification($this->kadiv->id_user, 'Pagu Anggaran Ditetapkan');
        $this->assertSame(route('kadiv.pengajuanDana'), $pagu->urlFor($this->kadiv));
        $this->actingAs($this->kadiv)->get($pagu->urlFor($this->kadiv))->assertOk();

        if (class_exists('App\\Models\\SuratPeringatan') && Route::has('hrd.suratPeringatan.index')) {
            $legal = $this->makeWorkflowActor('LGL', 'legal.one', 'ROLE-STAFF', 'DIV-IT', 'Legal Satu', 'Legal Officer');
            $sp = SuratPeringatan::create([
                'sp_number' => 'SP-NAV-TEST',
                'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
                'level' => 1,
                'status' => SuratPeringatan::STATUS_DITERUSKAN_LEGAL,
                'trigger_start' => now()->subMonth()->startOfMonth()->toDateString(),
                'trigger_end' => now()->subMonth()->endOfMonth()->toDateString(),
                'forwarded_by' => $this->hrd->id_user,
                'legal_karyawan_id_karyawan' => $legal->karyawan_id_karyawan,
            ]);

            $hrdSp = $this->notificationWithTarget(
                $this->hrd->id_user,
                'SP diterbitkan Legal',
                Notifikasi::RELATED_SURAT_PERINGATAN,
                (string) $sp->id,
            );
            $this->assertSame(route('hrd.suratPeringatan.index'), $hrdSp->urlFor($this->hrd));
            $this->actingAs($this->hrd)->get($hrdSp->urlFor($this->hrd))->assertOk();

            if (Route::has('legal.suratPeringatan.show')) {
                $legalSp = $this->notificationWithTarget(
                    $legal->id_user,
                    'SP karyawan diteruskan ke Legal',
                    Notifikasi::RELATED_SURAT_PERINGATAN,
                    (string) $sp->id,
                );
                $this->assertSame(route('legal.suratPeringatan.show', $sp->id), $legalSp->urlFor($legal));
                $this->actingAs($legal)->get($legalSp->urlFor($legal))->assertOk();
            }
        }

        if (Route::has('staff.kehadiran.index')) {
            $attendance = $this->notificationWithTarget($this->staff->id_user, 'Status kehadiran diubah HRD');
            $this->assertSame(route('staff.kehadiran.index'), $attendance->urlFor($this->staff));
            $this->actingAs($this->staff)->get($attendance->urlFor($this->staff))->assertOk();
        }
    }

    public function test_payloads_and_rendered_widgets_expose_the_resolved_url(): void
    {
        $task = Tugas::withoutEvents(fn () => Tugas::create([
            'id_tugas' => 'TG-NAV-PAYLOAD',
            'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
            'judul_tugas' => 'Payload Navigasi',
            'deskripsi' => 'Cek url di payload.',
            'deadline' => now()->addDays(2),
            'progress' => '0',
            'status' => Tugas::STATUS_BERJALAN,
            'tanggal_dibuat' => now(),
            'tanggal_update' => now(),
        ]));

        $this->notificationWithTarget($this->staff->id_user, 'Tugas Baru', Notifikasi::RELATED_TUGAS, $task->id_tugas);
        $this->notificationWithTarget($this->staff->id_user, 'Surat Izin Disetujui', null, null);
        $this->notificationWithTarget($this->staff->id_user, 'Notifikasi Bebas', null, null);

        $dashboard = $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/staff/dashboard')
            ->assertOk();

        $items = collect($dashboard->json('data.notifikasi_terbaru'))->keyBy('judul_notifikasi');
        $this->assertSame(route('tugas.detail', $task->id_tugas), $items['Tugas Baru']['url']);
        $this->assertSame(route('staff.suratIzin'), $items['Surat Izin Disetujui']['url']);
        $this->assertSame(route('dashboard'), $items['Notifikasi Bebas']['url']);

        $center = $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/staff/notifikasi')
            ->assertOk();

        $centerItems = collect($center->json('data'))->keyBy('judul_notifikasi');
        $this->assertSame(route('tugas.detail', $task->id_tugas), $centerItems['Tugas Baru']['url']);
        $this->assertSame($task->id_tugas, $centerItems['Tugas Baru']['tugas_id_tugas']);

        // Kadiv payload: a finance record must resolve to the finance route.
        $this->notificationWithTarget(
            $this->kadiv->id_user,
            'Dana Dicairkan',
            Notifikasi::RELATED_PERMINTAAN_DANA,
            'KPD-PAYLOAD',
        );

        $kadivDashboard = $this->actingAs($this->kadiv, 'sanctum')
            ->getJson('/api/kadiv/dashboard')
            ->assertOk();

        $kadivItems = collect($kadivDashboard->json('data.notifikasi_terbaru'))->keyBy('judul_notifikasi');
        $this->assertSame(route('kadiv.pengajuanDana.riwayat'), $kadivItems['Dana Dicairkan']['url']);

        // HRD widget renders hrefs for surat izin, booking and SP.
        $hrdSurat = $this->notificationWithTarget(
            $this->hrd->id_user,
            'Surat Izin Menunggu Persetujuan HRD',
            Notifikasi::RELATED_SURAT_IZIN,
            'SNV-PAYLOAD',
        );
        $hrdBooking = $this->notificationWithTarget(
            $this->hrd->id_user,
            'Booking Masuk',
            Notifikasi::RELATED_BOOKING,
            'BOOK-PAYLOAD',
        );
        $this->actingAs($this->hrd)
            ->get(route('hrd.dashboard'))
            ->assertOk()
            ->assertSee(route('hrd.suratIzin'), false)
            ->assertSee(route('hrd.suratBooking'), false);

        $this->assertSame(route('hrd.suratIzin'), $hrdSurat->urlFor($this->hrd));
        $this->assertSame(route('hrd.suratBooking'), $hrdBooking->urlFor($this->hrd));

        if (Route::has('hrd.suratPeringatan.index')) {
            $hrdSp = $this->notificationWithTarget(
                $this->hrd->id_user,
                'SP diterbitkan Legal',
                Notifikasi::RELATED_SURAT_PERINGATAN,
                '9',
            );
            $this->assertSame(route('hrd.suratPeringatan.index'), $hrdSp->urlFor($this->hrd));
        }

        // Direktur: dashboard rows link, the notification page is HTML, and
        // the JSON API keeps the resolved URL.
        $direkturNotif = $this->notificationWithTarget(
            $this->direktur->id_user,
            'Booking Disetujui',
            Notifikasi::RELATED_BOOKING,
            'BOOK-DIR',
        );

        $this->actingAs($this->direktur)
            ->get(route('direktur.notifikasi'))
            ->assertOk()
            ->assertSee('Pusat Notifikasi')
            ->assertSee(route('hrd.suratBooking'), false);

        $this->actingAs($this->direktur)
            ->getJson(route('direktur.notifikasi'))
            ->assertOk()
            ->assertJsonPath('data.0.url', route('hrd.suratBooking'))
            ->assertJsonPath('data.0.judul_notifikasi', 'Booking Disetujui');

        $this->assertSame(route('hrd.suratBooking'), $direkturNotif->urlFor($this->direktur));
    }

    public function test_dummy_navigation_seeder_is_complete_and_idempotent(): void
    {
        $this->seed(DummyNotificationNavigationSeeder::class);
        $this->seed(DummyNotificationNavigationSeeder::class);

        $staff = User2::where('username', 'nav.staff')->firstOrFail();
        $kadiv = User2::where('username', 'nav.kadiv')->firstOrFail();
        $finance = User2::where('username', 'nav.finance')->firstOrFail();
        $hrd = User2::where('username', 'nav.hrd')->firstOrFail();
        $direktur = User2::where('username', 'nav.direktur')->firstOrFail();
        $legal = User2::where('username', 'nav.legal')->firstOrFail();

        $this->assertSame(1, Notifikasi::where('id_notifikasi', 'NTF-NAV-STF-TUGAS')->count());
        $this->assertSame(1, Notifikasi::where('id_notifikasi', 'NTF-NAV-KAD-PESAN')->count());

        $expectations = [
            [$staff, 'NTF-NAV-STF-TUGAS', route('tugas.detail', 'TG-NAV01')],
            [$staff, 'NTF-NAV-STF-IZIN', route('staff.suratIzin')],
            [$kadiv, 'NTF-NAV-KAD-PESAN', route('kadiv.pesan.show', 'PSN-NAV02')],
            [$kadiv, 'NTF-NAV-KAD-DANA', route('kadiv.pengajuanDana.riwayat')],
            [$finance, 'NTF-NAV-FIN-DANA', route('kadiv.keuangan.permintaan.show', 'KPD-NAV1')],
            [$finance, 'NTF-NAV-FIN-LAPORAN', route('kadiv.keuangan.laporan')],
            [$hrd, 'NTF-NAV-HRD-BOOKING', route('hrd.suratBooking')],
            [$direktur, 'NTF-NAV-DIR-BOOKING', route('hrd.suratBooking')],
        ];

        if (Route::has('hrd.suratPeringatan.index')) {
            $expectations[] = [$hrd, 'NTF-NAV-HRD-SP', route('hrd.suratPeringatan.index')];

            if (Route::has('legal.suratPeringatan.show')) {
                $expectations[] = [$legal, 'NTF-NAV-LGL-SP', null];
            }
        }

        foreach ($expectations as [$user, $id, $expected]) {
            $notif = Notifikasi::findOrFail($id);

            if ($expected === null) {
                $this->assertStringContainsString('/legal/surat-peringatan/', $notif->urlFor($user));

                continue;
            }

            $this->assertSame($expected, $notif->urlFor($user), $id);
        }

        // One URL per role still renders (spot-check the deepest pages).
        $this->actingAs($finance)->get(route('kadiv.keuangan.permintaan.show', 'KPD-NAV1'))->assertOk();
        $this->actingAs($direktur)->get(route('direktur.notifikasi'))->assertOk();

        if (Route::has('hrd.suratPeringatan.index')) {
            $this->actingAs($hrd)->get(route('hrd.suratPeringatan.index'))->assertOk();
        }

        if (class_exists('App\\Models\\SuratPeringatan') && Route::has('legal.suratPeringatan.show')) {
            $this->assertTrue($legal->karyawan->isLegal(), 'nav.legal must satisfy legal.position');
            $spDummy = SuratPeringatan::where('sp_number', 'SP-NAV-001')->firstOrFail();
            $this->actingAs($legal)->get(route('legal.suratPeringatan.show', $spDummy->id))->assertOk();
        }
    }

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

    private function latestNotification(string $userId, string $title): Notifikasi
    {
        return Notifikasi::query()
            ->where('user_id_user', $userId)
            ->where('judul_notifikasi', $title)
            ->latest('created_at')
            ->latest('id_notifikasi')
            ->firstOrFail();
    }

    private function notificationWithTarget(
        string $userId,
        string $title,
        ?string $relatedType = null,
        ?string $relatedId = null,
    ): Notifikasi {
        return Notifikasi::create([
            'id_notifikasi' => Notifikasi::generateId(),
            'judul_notifikasi' => $title,
            'isi_notif' => $title.' (dummy)',
            'tugas_id_tugas' => $relatedType === Notifikasi::RELATED_TUGAS ? $relatedId : null,
            'pesan_id_pesan' => $relatedType === Notifikasi::RELATED_PESAN ? $relatedId : null,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $userId,
        ]);
    }
}
