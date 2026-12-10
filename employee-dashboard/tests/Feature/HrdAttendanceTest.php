<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendancePunch;
use App\Models\Divisi;
use App\Models\Holiday;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\Role;
use App\Models\SuratIzin;
use App\Models\SuratPeringatan;
use App\Models\User2;
use App\Services\AttendanceReconciler;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HrdAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User2 $hrd;

    private Karyawan $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-HRD', 'nama_role' => 'HRD'],
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'Staff'],
        ]);

        Divisi::create([
            'id_divisi' => 'DIV-IT',
            'kode_divisi' => 'IT',
            'nama_divisi' => 'Teknologi Informasi',
            'status_aktif' => 'Aktif',
        ]);

        $this->employee = Karyawan::create([
            'id_karyawan' => 'KRY-A',
            'fingerprint_id' => '101',
            'nama' => 'Andi Wijaya',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'Engineer',
            'divisi_id_divisi' => 'DIV-IT',
        ]);

        Karyawan::create([
            'id_karyawan' => 'KRY-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '1990-01-01',
            'tanggal_masuk' => '2020-01-01',
            // Di luar cakupan rekonsiliasi pada test agar hitungan baris fokus ke KRY-A.
            'aktif' => false,
            'no_telepon' => '0812',
            'jabatan' => 'HRD',
            'divisi_id_divisi' => 'DIV-IT',
        ]);

        $this->hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrduser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'KRY-HRD',
        ]);
    }

    private function csvUpload(string $csv): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('absen.csv', $csv);
    }

    private function statusOn(string $date): ?string
    {
        return Attendance::query()
            ->where('karyawan_id_karyawan', 'KRY-A')
            ->whereDate('date', $date)
            ->value('status');
    }

    public function test_import_classifies_hadir_terlambat_and_alpha_and_counts_unmapped(): void
    {
        // 2026-12-07 Mon, 08 Tue, 12 Sat are workdays; 13 Sun is not.
        $csv = implode("\n", [
            'PIN,Nama,Tanggal,Jam Masuk,Jam Keluar',
            '101,Andi,07/12/2026,07:45,16:00',
            '101,Andi,08/12/2026,07:46,16:00',
            '101,Andi,12/12/2026,07:30,12:00',
            '999,Tidak Dikenal,07/12/2026,07:30,16:00',
        ]);

        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.import'), ['file' => $this->csvUpload($csv)])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('hadir', $this->statusOn('2026-12-07'), '07:45 tepat waktu = hadir');
        $this->assertSame('terlambat', $this->statusOn('2026-12-08'), '07:46 = terlambat');
        $this->assertSame(1, (int) Attendance::whereDate('date', '2026-12-08')->value('late_minutes'));
        $this->assertSame('hadir', $this->statusOn('2026-12-12'), 'Sabtu adalah hari kerja');
        $this->assertSame('alpha', $this->statusOn('2026-12-09'), 'tanpa punch & izin = alpha sementara');
        $this->assertNull($this->statusOn('2026-12-13'), 'Minggu tidak dibuatkan baris');

        $this->assertDatabaseCount('attendances', 6); // Mon–Sat 07–12, tanpa baris Minggu
    }

    public function test_reimport_is_idempotent(): void
    {
        $csv = "PIN,Tanggal,Jam Masuk,Jam Keluar\n101,07/12/2026,07:40,16:00\n";

        $this->actingAs($this->hrd)->post(route('hrd.kehadiran.import'), ['file' => $this->csvUpload($csv)])
            ->assertSessionHas('success');
        // Re-importing the same file must succeed, not fail on the unique key.
        $this->actingAs($this->hrd)->post(route('hrd.kehadiran.import'), ['file' => $this->csvUpload($csv)])
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $this->assertSame(1, Attendance::whereDate('date', '2026-12-07')->count());
    }

    public function test_semicolon_delimited_csv_is_parsed(): void
    {
        $csv = implode("\n", [
            'PIN;Nama;Tanggal;Jam Masuk;Jam Keluar',
            '101;Andi;07/12/2026;07:30;16:00',
        ]);

        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.import'), ['file' => $this->csvUpload($csv)])
            ->assertSessionHas('success');

        $this->assertSame('hadir', $this->statusOn('2026-12-07'));
    }

    public function test_cancelled_sp_candidate_is_not_recreated(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-09')
        );

        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $date) {
            $this->actingAs($this->hrd)
                ->post(route('hrd.kehadiran.confirmAlpha', Attendance::whereDate('date', $date)->firstOrFail()))
                ->assertRedirect();
        }

        $sp = SuratPeringatan::sole();
        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.cancel', $sp), ['catatan' => 'salah deteksi'])
            ->assertRedirect();
        $this->assertSame(SuratPeringatan::STATUS_DIBATALKAN, $sp->fresh()->status);

        // Next nightly/import run must not resurrect the cancelled candidate.
        $created = app(AttendanceReconciler::class)->detectSpCandidates();

        $this->assertSame(0, $created);
        $this->assertSame(1, SuratPeringatan::where('karyawan_id_karyawan', 'KRY-A')->count());
        $this->assertSame(SuratPeringatan::STATUS_DIBATALKAN, $sp->fresh()->status);
    }

    public function test_approved_izin_prunes_stale_sp_candidate(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-09')
        );

        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $date) {
            $this->actingAs($this->hrd)
                ->post(route('hrd.kehadiran.confirmAlpha', Attendance::whereDate('date', $date)->firstOrFail()))
                ->assertRedirect();
        }
        $sp = SuratPeringatan::sole();
        $this->assertSame(SuratPeringatan::STATUS_KANDIDAT, $sp->status);

        // HRD later approves a Sakit izin covering one of the alpha days.
        $izin = SuratIzin::create([
            'id_surat' => 'SI-T9',
            'karyawan_id_karyawan' => 'KRY-A',
            'tanggal_pengajuan' => '2026-12-08',
            'jenis_izin' => 'Sakit',
            'kategori_pengajuan' => 'Izin',
            'judul_surat' => 'Pengajuan Izin - Sakit',
            'tanggal_mulai' => '2026-12-08',
            'tanggal_selesai' => '2026-12-08',
            'status' => 'Pending',
            'tahap' => 'hrd',
        ]);

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $izin))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(SuratPeringatan::STATUS_DIBATALKAN, $sp->fresh()->status);
    }

    public function test_manual_punch_resubmission_replaces_not_duplicates(): void
    {
        $payload = [
            'karyawan_id' => 'KRY-A',
            'date' => '2026-12-08',
            'clock_in' => '07:30',
            'note' => 'input awal',
        ];

        $this->actingAs($this->hrd)->post(route('hrd.kehadiran.manual'), $payload)->assertSessionHas('success');
        $this->actingAs($this->hrd)->post(route('hrd.kehadiran.manual'), array_merge($payload, [
            'clock_in' => '07:20',
            'note' => 'koreksi',
        ]))->assertSessionHas('success');

        $this->assertSame(1, AttendancePunch::whereDate('occurred_at', '2026-12-08')->count());
        $this->assertSame('07:20', substr((string) Attendance::whereDate('date', '2026-12-08')->value('clock_in'), 0, 5));
    }

    public function test_holiday_is_not_a_workday(): void
    {
        Holiday::create([
            'date' => '2026-12-09',
            'name' => 'Libur Nasional',
            'type' => Holiday::TYPE_NATIONAL,
        ]);

        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-11')
        );

        $this->assertNull($this->statusOn('2026-12-09'));
        $this->assertSame('alpha', $this->statusOn('2026-12-10'));
    }

    public function test_approved_sakit_izin_on_approve_hook_replaces_alpha(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-09'),
            Carbon::parse('2026-12-09')
        );
        $this->assertSame('alpha', $this->statusOn('2026-12-09'));

        $izin = SuratIzin::create([
            'id_surat' => 'SI-T1',
            'karyawan_id_karyawan' => 'KRY-A',
            'tanggal_pengajuan' => '2026-12-09',
            'jenis_izin' => 'Sakit',
            'kategori_pengajuan' => 'Izin',
            'judul_surat' => 'Pengajuan Izin - Sakit',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-09',
            'status' => 'Pending',
            'tahap' => 'hrd',
        ]);

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $izin))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('sakit', $this->statusOn('2026-12-09'));
    }

    public function test_three_confirmed_alphas_create_sp_candidate_forwarded_to_legal(): void
    {
        Karyawan::create([
            'id_karyawan' => 'KRY-LGL',
            'nama' => 'Legal Officer',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '1992-01-01',
            'tanggal_masuk' => '2020-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'Legal',
            'divisi_id_divisi' => 'DIV-IT',
        ]);
        $legalUser = User2::create([
            'id_user' => 'USR-LGL',
            'username' => 'legaluser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-LGL',
        ]);

        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-09')
        );

        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $date) {
            $attendance = Attendance::whereDate('date', $date)->firstOrFail();
            $this->actingAs($this->hrd)
                ->post(route('hrd.kehadiran.confirmAlpha', $attendance))
                ->assertRedirect();
        }

        $sp = SuratPeringatan::sole();
        $this->assertSame(SuratPeringatan::STATUS_KANDIDAT, $sp->status);

        // Kartu Kandidat SP di halaman Kehadiran mengarah ke halaman SP sendiri.
        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran'))
            ->assertOk()
            ->assertSee('Cek detail')
            ->assertSee(route('hrd.suratPeringatan.index'), false);
        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.index'))
            ->assertOk()
            ->assertSee('Surat Peringatan')
            ->assertSee('Andi Wijaya');
        $this->assertSame('2026-12-07', $sp->trigger_start->toDateString());
        $this->assertSame('2026-12-09', $sp->trigger_end->toDateString());

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.forward', $sp))
            ->assertRedirect();

        $sp->refresh();
        $this->assertSame(SuratPeringatan::STATUS_DITERUSKAN_LEGAL, $sp->status);
        $this->assertSame('KRY-LGL', $sp->legal_karyawan_id_karyawan);
        $this->assertNotNull($sp->forwarded_to_legal_at);
        $this->assertTrue(
            Notifikasi::where('user_id_user', $legalUser->id_user)->exists(),
            'Legal menerima notifikasi SP'
        );
    }

    public function test_page_groups_rows_by_date_and_shows_pin_banner(): void
    {
        Karyawan::create([
            'id_karyawan' => 'KRY-NOPIN',
            'nama' => 'Belum Ada PIN',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => 'DIV-IT',
        ]);

        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-08'),
            ['KRY-A']
        );

        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran', ['from' => '2026-12-07', 'to' => '2026-12-08']))
            ->assertOk()
            ->assertSee(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d F Y'))
            ->assertSee(Carbon::parse('2026-12-08')->locale('id')->translatedFormat('l, d F Y'))
            ->assertSee('Menampilkan')
            ->assertSee('Petakan PIN')
            ->assertDontSee('Rekap dari fingerprint, surat izin yang disetujui, dan hari libur.');
    }

    public function test_daily_page_paginates_whole_day_groups(): void
    {
        // 6 workdays (Mon–Sat, 7–12 Dec 2026).
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-12'),
            ['KRY-A']
        );

        $params = ['from' => '2026-12-07', 'to' => '2026-12-12'];

        $page1 = $this->actingAs($this->hrd)->get(route('hrd.daftarKehadiran', $params + ['page' => 1]));
        $page1->assertOk();
        $html1 = $page1->getContent();
        $this->assertSame(5, substr_count($html1, 'class="bg-[#F8FAFC]"'), 'Halaman 1 memuat 5 grup tanggal');
        $this->assertStringNotContainsString(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d F Y'), $html1);

        $page2 = $this->actingAs($this->hrd)->get(route('hrd.daftarKehadiran', $params + ['page' => 2]));
        $page2->assertOk();
        $html2 = $page2->getContent();
        $this->assertSame(1, substr_count($html2, 'class="bg-[#F8FAFC]"'), 'Halaman 2 memuat 1 grup tanggal');
        $this->assertStringContainsString(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d F Y'), $html2);
        $page2->assertSee('dari 6 hari');
    }

    public function test_monthly_recap_matrix_totals(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');

        foreach (['2026-12-07', '2026-12-08'] as $date) {
            AttendancePunch::create([
                'karyawan_id_karyawan' => 'KRY-A',
                'type' => 'in',
                'occurred_at' => $date.' 07:30:00',
                'source' => 'web',
            ]);
        }
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-09'),
            ['KRY-A']
        );

        $this->actingAs($this->hrd)
            ->get(route('hrd.rekapKehadiran', ['month' => '2026-12', 'q' => 'Andi']))
            ->assertOk()
            ->assertSee('Rekap Kehadiran Bulanan')
            ->assertSee('Andi Wijaya')
            ->assertViewHas('matrix', function (array $matrix): bool {
                $row = collect($matrix)->first(fn ($r) => $r['employee']->id_karyawan === 'KRY-A');

                return $row !== null
                    && $row['totals']['hadir'] === 2
                    && $row['totals']['alpha'] === 1
                    && $row['percentage'] === 25; // 2 hadir / 8 hari kerja s.d. 9 Des
            });
    }

    public function test_page_renders_for_hrd_and_staff_cannot_access(): void
    {
        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran'))
            ->assertOk()
            ->assertSee('Kehadiran Karyawan')
            ->assertSee('Impor Data Fingerprint')
            ->assertSee('modalImportFingerprint', false)
            // Status override was removed: Input Manual is the only correction path.
            ->assertDontSee('modalUbahStatus', false)
            ->assertDontSee('Ubah Status Kehadiran');

        Karyawan::create([
            'id_karyawan' => 'KRY-STAFF',
            'nama' => 'Staff User',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => 'DIV-IT',
        ]);
        $staff = User2::create([
            'id_user' => 'USR-STAFF',
            'username' => 'staffuser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-STAFF',
        ]);

        $this->actingAs($staff)->get(route('hrd.daftarKehadiran'))->assertRedirect();
        $this->actingAs($staff)->post(route('hrd.kehadiran.import'), [
            'file' => $this->csvUpload("PIN,Tanggal,Jam Masuk\n101,07/12/2026,07:40\n"),
        ])->assertRedirect();
        $this->assertDatabaseCount('attendance_imports', 0);
    }
}
