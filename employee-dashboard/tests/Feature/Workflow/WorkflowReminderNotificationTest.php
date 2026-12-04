<?php

namespace Tests\Feature\Workflow;

use App\Models\CalendarNote;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Covers reminder-style notifications produced from calendar notes, task
 * deadlines and contract dates, plus the per-user filtering of the
 * notification center.
 */
class WorkflowReminderNotificationTest extends TestCase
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

    public function test_calendar_task_and_contract_reminders_use_the_correct_details(): void
    {
        $besok = now()->addDay();
        $besokLabel = $besok->copy()->locale('id')->isoFormat('dddd, D MMMM Y');

        CalendarNote::create([
            'user_id_user' => $this->staff->id_user,
            'tanggal' => $besok->toDateString(),
            'judul' => 'Rapat Besok',
            'detail' => 'Bahas roadmap.',
            'reminder_days_before' => 1,
        ]);

        Tugas::withoutEvents(fn () => Tugas::create([
            'id_tugas' => 'TG900',
            'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
            'judul_tugas' => 'Deadline Besok',
            'deskripsi' => 'Task untuk pengingat.',
            'deadline' => $besok->copy()->setTime(16, 0)->format('Y-m-d H:i:s'),
            'progress' => '0',
            'status' => Tugas::STATUS_BERJALAN,
            'tanggal_dibuat' => now(),
            'tanggal_update' => now(),
        ]));

        $kontrak = now()->addDays(14);
        $kontrakLabel = $kontrak->copy()->locale('id')->isoFormat('D MMMM Y');

        Karyawan::whereKey($this->staff->karyawan_id_karyawan)->update([
            'tanggal_akhir_kontrak' => $kontrak->toDateString(),
        ]);

        $dashboard = $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/staff/dashboard')
            ->assertOk();

        $items = collect($dashboard->json('data.notifikasi_terbaru'));

        $kalender = $items->firstWhere('judul_notifikasi', 'Pengingat Kalender');
        $this->assertNotNull($kalender);
        $this->assertSame(
            'Catatan "Rapat Besok" dijadwalkan besok, '.$besokLabel.'.',
            $kalender['isi_notif']
        );

        $tugas = $items->firstWhere('judul_notifikasi', 'Pengingat Tugas');
        $this->assertNotNull($tugas);
        $this->assertSame(
            'Tugas "Deadline Besok" tenggat waktunya besok, '.$besokLabel.' pukul 16.00.',
            $tugas['isi_notif']
        );
        $this->assertSame('TG900', $tugas['tugas_id_tugas']);

        $pengingatKontrak = $items->firstWhere('judul_notifikasi', 'Pengingat Kontrak Kerja');
        $this->assertNotNull($pengingatKontrak);
        $this->assertSame(
            'Kontrak kerja Anda akan berakhir pada '.$kontrakLabel
                .' (14 hari lagi). Harap hubungi HRD untuk tindak lanjut.',
            $pengingatKontrak['isi_notif']
        );

        // The same reminders are exposed by the notification center endpoint.
        $center = $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/staff/notifikasi')
            ->assertOk();

        $titles = collect($center->json('data'))->pluck('judul_notifikasi');
        $this->assertTrue($titles->contains('Pengingat Kalender'));
        $this->assertTrue($titles->contains('Pengingat Tugas'));
        $this->assertTrue($titles->contains('Pengingat Kontrak Kerja'));

        // Another employee with no notes/tasks/contract sees none of them.
        $other = $this->makeWorkflowActor(
            'OTH2',
            'staff.other2',
            'ROLE-STAFF',
            'DIV-IT',
            'Staff Lain',
            'Staff IT',
        );

        $otherItems = collect(
            $this->actingAs($other, 'sanctum')
                ->getJson('/api/staff/dashboard')
                ->assertOk()
                ->json('data.notifikasi_terbaru')
        );

        $this->assertNull($otherItems->firstWhere('judul_notifikasi', 'Pengingat Kalender'));
        $this->assertNull($otherItems->firstWhere('judul_notifikasi', 'Pengingat Tugas'));
        $this->assertNull($otherItems->firstWhere('judul_notifikasi', 'Pengingat Kontrak Kerja'));
    }

    public function test_hrd_contract_reminders_distinguish_expired_and_upcoming_contracts(): void
    {
        $expiredDate = now()->subDay();
        $expiredLabel = $expiredDate->copy()->locale('id')->isoFormat('D MMMM Y');
        $upcomingDate = now()->addDays(14);
        $upcomingLabel = $upcomingDate->copy()->locale('id')->isoFormat('D MMMM Y');

        Karyawan::create([
            'id_karyawan' => 'KRY-EXP',
            'nama' => 'Kontrak Habis',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_masuk' => '2025-01-01',
            'tanggal_akhir_kontrak' => $expiredDate->toDateString(),
            'jabatan' => 'Staff IT',
            'divisi_id_divisi' => 'DIV-IT',
            'status_aktif' => 'Aktif',
            'aktif' => true,
        ]);

        Karyawan::whereKey($this->staff->karyawan_id_karyawan)->update([
            'tanggal_akhir_kontrak' => $upcomingDate->toDateString(),
        ]);

        $response = $this->actingAs($this->hrd, 'sanctum')
            ->getJson('/api/hrd/dashboard')
            ->assertOk();

        $items = collect($response->json('data.notifikasi_kontrak'));

        $expired = $items->firstWhere('judul_notifikasi', 'Kontrak Kerja Berakhir');
        $this->assertNotNull($expired);
        $this->assertSame(
            'Kontrak kerja Kontrak Habis telah berakhir pada '.$expiredLabel.'.',
            $expired['isi_notif']
        );

        $upcoming = $items->firstWhere('judul_notifikasi', 'Pengingat Kontrak Kerja');
        $this->assertNotNull($upcoming);
        $this->assertSame(
            'Kontrak kerja Staff Satu akan berakhir pada '.$upcomingLabel.' (14 hari lagi).',
            $upcoming['isi_notif']
        );
    }

    public function test_notification_center_only_shows_the_users_own_active_notifications(): void
    {
        // Legacy conversational prefixes are stripped for display.
        Notifikasi::create([
            'id_notifikasi' => 'NTF-STAFF-1',
            'judul_notifikasi' => 'Pesan Baru',
            'isi_notif' => 'Anda menerima pesan: Halo semua.',
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $this->staff->id_user,
        ]);

        Notifikasi::create([
            'id_notifikasi' => 'NTF-STAFF-BDAY',
            'judul_notifikasi' => 'Selamat Ulang Tahun!',
            'isi_notif' => 'Hari ini Seseorang berulang tahun.',
            'tanggal_notifikasi' => now()->subDay()->toDateString(),
            'user_id_user' => $this->staff->id_user,
        ]);

        Notifikasi::create([
            'id_notifikasi' => 'NTF-FIN-1',
            'judul_notifikasi' => 'Rahasia Finance',
            'isi_notif' => 'Hanya untuk Finance.',
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $this->financeKadiv->id_user,
        ]);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/staff/notifikasi')
            ->assertOk();

        $items = collect($response->json('data'));

        $pesan = $items->firstWhere('judul_notifikasi', 'Pesan Baru');
        $this->assertNotNull($pesan);
        // "Anda menerima pesan: " is display-only legacy noise.
        $this->assertSame('Halo semua.', $pesan['isi_notif']);

        $this->assertNull($items->firstWhere('judul_notifikasi', 'Rahasia Finance'));
        $this->assertNull($items->firstWhere('judul_notifikasi', 'Selamat Ulang Tahun!'));

        // The dashboard applies the same ownership and expiry filters.
        $dashboardItems = collect(
            $this->actingAs($this->staff, 'sanctum')
                ->getJson('/api/staff/dashboard')
                ->assertOk()
                ->json('data.notifikasi_terbaru')
        );

        $this->assertNotNull($dashboardItems->firstWhere('judul_notifikasi', 'Pesan Baru'));
        $this->assertNull($dashboardItems->firstWhere('judul_notifikasi', 'Rahasia Finance'));
        $this->assertNull($dashboardItems->firstWhere('judul_notifikasi', 'Selamat Ulang Tahun!'));

        // Addressed notifications keep their record links in the dashboard payload.
        Notifikasi::create([
            'id_notifikasi' => 'NTF-STAFF-TUGAS',
            'judul_notifikasi' => 'Tugas Baru',
            'isi_notif' => 'Tugas spesifik',
            'tugas_id_tugas' => 'TG901',
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $this->staff->id_user,
        ]);

        $withLink = collect(
            $this->actingAs($this->staff, 'sanctum')
                ->getJson('/api/staff/dashboard')
                ->assertOk()
                ->json('data.notifikasi_terbaru')
        )->firstWhere('judul_notifikasi', 'Tugas Baru');

        $this->assertNotNull($withLink);
        $this->assertSame('TG901', $withLink['tugas_id_tugas']);
    }
}
