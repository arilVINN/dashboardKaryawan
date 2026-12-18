<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceAuditLog;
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
use Illuminate\Support\Facades\Storage;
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

    private function statusOn(string $date): ?string
    {
        return Attendance::query()
            ->where('karyawan_id_karyawan', 'KRY-A')
            ->whereDate('date', $date)
            ->value('status');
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

    public function test_sheet_save_creates_rows_finalizes_alpha_audits_and_notifies(): void
    {
        $other = Karyawan::create([
            'id_karyawan' => 'KRY-B',
            'nama' => 'Budi Alpha',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => 'DIV-IT',
        ]);
        $employeeUser = User2::create([
            'id_user' => 'USR-A',
            'username' => 'andiuser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-A',
        ]);

        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [
                    ['karyawan_id' => 'KRY-A', 'status' => 'hadir', 'clock_in' => '07:30', 'clock_out' => '16:00', 'keterangan' => 'tepat waktu'],
                    ['karyawan_id' => 'KRY-B', 'status' => 'alpha'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('hadir', $this->statusOn('2026-12-07'));
        $rowA = Attendance::where('karyawan_id_karyawan', 'KRY-A')->sole();
        $this->assertSame('manual_hr', $rowA->source);
        $this->assertSame('tepat waktu', $rowA->keterangan);

        $rowB = Attendance::where('karyawan_id_karyawan', 'KRY-B')->sole();
        $this->assertSame('alpha', $rowB->status);
        $this->assertTrue($rowB->is_confirmed, 'Alpha tersimpan sebagai terkonfirmasi');

        $this->assertSame(2, AttendanceAuditLog::count());
        $this->assertTrue(
            Notifikasi::where('user_id_user', $employeeUser->id_user)
                ->where('judul_notifikasi', 'Absensi dicatat HRD')
                ->exists()
        );

        // Resubmitting replaces the same day's rows instead of duplicating.
        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [
                    ['karyawan_id' => 'KRY-A', 'status' => 'hadir', 'clock_in' => '07:20', 'keterangan' => 'koreksi'],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, Attendance::where('karyawan_id_karyawan', 'KRY-A')->count());
        $this->assertSame('07:20', substr((string) Attendance::where('karyawan_id_karyawan', 'KRY-A')->value('clock_in'), 0, 5));
    }

    public function test_sheet_alpha_choice_wins_over_filled_clock_time(): void
    {
        // Browser scenario: HR typed a jam masuk but explicitly picked Alpha
        // in the dropdown. The submitted status must be what is stored.
        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [
                    ['karyawan_id' => 'KRY-A', 'status' => 'alpha', 'clock_in' => '07:30', 'clock_out' => '16:00'],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertSame('alpha', $this->statusOn('2026-12-07'));
    }

    public function test_sheet_row_locked_for_any_approved_izin_including_partial(): void
    {
        SuratIzin::create([
            'id_surat' => 'SI-T7', 'karyawan_id_karyawan' => 'KRY-A',
            'tanggal_pengajuan' => '2026-12-07', 'jenis_izin' => 'Lupa Absen', 'kategori_pengajuan' => 'Izin',
            'jam_pengajuan' => '07:35', 'judul_surat' => 'Pengajuan Izin - Lupa Absen',
            'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-07',
            'status' => 'Disetujui', 'tahap' => 'selesai',
        ]);
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-07'), ['KRY-A']
        );
        $this->assertSame('hadir', $this->statusOn('2026-12-07'));

        // Even an explicit Alpha pick in the sheet must not overwrite it.
        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [['karyawan_id' => 'KRY-A', 'status' => 'alpha']],
            ])
            ->assertSessionHas('success');

        $this->assertSame('hadir', $this->statusOn('2026-12-07'));
    }

    public function test_sheet_rejects_clock_out_before_in_and_duplicate_rows(): void
    {
        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [['karyawan_id' => 'KRY-A', 'status' => 'hadir', 'clock_in' => '16:00', 'clock_out' => '07:30']],
            ])
            ->assertSessionHasErrors('rows');
        $this->assertNull($this->statusOn('2026-12-07'));

        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [
                    ['karyawan_id' => 'KRY-A', 'status' => 'hadir', 'clock_in' => '07:30'],
                    ['karyawan_id' => 'KRY-A', 'status' => 'alpha'],
                ],
            ])
            ->assertSessionHasErrors('rows.1.karyawan_id');
    }

    public function test_sheet_excludes_employees_before_their_start_date(): void
    {
        Karyawan::create([
            'id_karyawan' => 'KRY-FUTURE', 'nama' => 'Baru Mulai', 'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-01-01', 'tanggal_masuk' => '2026-12-08', 'aktif' => true,
            'no_telepon' => '0812', 'jabatan' => 'Staff', 'divisi_id_divisi' => 'DIV-IT',
        ]);

        $this->actingAs($this->hrd)
            ->get(route('hrd.lembarKehadiran', ['date' => '2026-12-07']))
            ->assertOk()
            ->assertDontSee('Baru Mulai');

        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [['karyawan_id' => 'KRY-FUTURE', 'status' => 'hadir', 'clock_in' => '07:30']],
            ])
            ->assertSessionHasErrors('rows');
        $this->assertNull(Attendance::where('karyawan_id_karyawan', 'KRY-FUTURE')->whereDate('date', '2026-12-07')->value('status'));
    }

    public function test_sheet_save_rejects_invalid_status_and_future_date(): void
    {
        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-07',
                'rows' => [['karyawan_id' => 'KRY-A', 'status' => 'bolos']],
            ])
            ->assertSessionHasErrors('rows.0.status');

        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => now()->addDay()->toDateString(),
                'rows' => [['karyawan_id' => 'KRY-A', 'status' => 'hadir']],
            ])
            ->assertSessionHas('error');
    }

    public function test_lembar_uses_typed_time_inputs(): void
    {
        $this->actingAs($this->hrd)
            ->get(route('hrd.lembarKehadiran', ['date' => '2026-12-07']))
            ->assertOk()
            ->assertSee('name="rows[0][clock_in]"', false)
            ->assertSee('placeholder="07:45"', false)
            ->assertDontSee('type="time"', false)
            // Date selector is the native picker (Indonesian locale) under an
            // overlay that displays dd MMM yyyy.
            ->assertSee('type="date"', false)
            ->assertSee('lang="id-ID"', false)
            ->assertSee('value="2026-12-07"', false)
            ->assertSee('>07 Des 2026<', false)
            ->assertSee('js-native-date-display', false);

        // The Indonesian display format also works as the ?date= parameter.
        $this->actingAs($this->hrd)
            ->get(route('hrd.lembarKehadiran', ['date' => '07 Des 2026']))
            ->assertOk()
            ->assertSee('value="2026-12-07"', false);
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

    public function test_filter_accepts_dd_mmm_yyyy_indonesian_dates(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-08'),
            ['KRY-A']
        );

        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran', ['from' => '07 Des 2026', 'to' => '08 Des 2026']))
            ->assertOk()
            ->assertSee('07 Des 2026')
            // Native pickers with the range guard rendered server-side.
            ->assertSee('type="date"', false)
            ->assertSee('lang="id-ID"', false)
            ->assertSee('min="2026-12-07"', false)
            ->assertSee('max="2026-12-08"', false)
            ->assertSee('js-native-date-display', false)
            ->assertSee(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d M Y'))
            ->assertViewHas('filters', fn (array $f) => $f['from'] === '2026-12-07' && $f['to'] === '2026-12-08');
    }

    public function test_summary_scope_is_labelled_with_period_and_chips(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-08'),
            ['KRY-A']
        );

        // Untouched default range reads as month-to-date, not a full recap.
        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran'))
            ->assertOk()
            ->assertSee('Ringkasan Periode')
            ->assertSee('Bulan berjalan');

        // Custom range + employee/status filters are spelled out, with chips.
        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran', [
                'from' => '07 Des 2026', 'to' => '08 Des 2026',
                'karyawan_id' => 'KRY-A', 'status' => 'alpha',
            ]))
            ->assertOk()
            ->assertSee('07 Des 2026 – 08 Des 2026')
            ->assertSee('Andi Wijaya')
            ->assertSee('kartu tetap menghitung semua status')
            ->assertDontSee('Semua karyawan · Semua divisi')
            ->assertDontSee('Periode:')
            ->assertSee('Status: Alpha')
            ->assertSee('semua periode');
    }

    public function test_page_groups_rows_by_date(): void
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

        // Give the first day a real clock pair so the labelled Jam cell renders.
        Attendance::whereDate('date', '2026-12-07')->update([
            'status' => 'hadir',
            'clock_in' => '07:30:00',
            'clock_out' => '16:00:00',
        ]);

        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran', ['from' => '2026-12-07', 'to' => '2026-12-08']))
            ->assertOk()
            ->assertSee(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d M Y'))
            ->assertSee(Carbon::parse('2026-12-08')->locale('id')->translatedFormat('l, d M Y'))
            ->assertSee('07:30')
            ->assertDontSee('Finalisasi lewat Input Kehadiran')
            ->assertDontSee('terkonfirmasi ·')
            ->assertSee('>Aksi</th>', false)
            ->assertSee('Konfirmasi')
            ->assertSee('Menampilkan')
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
        $this->assertStringNotContainsString(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d M Y'), $html1);

        $page2 = $this->actingAs($this->hrd)->get(route('hrd.daftarKehadiran', $params + ['page' => 2]));
        $page2->assertOk();
        $html2 = $page2->getContent();
        $this->assertSame(1, substr_count($html2, 'class="bg-[#F8FAFC]"'), 'Halaman 2 memuat 1 grup tanggal');
        $this->assertStringContainsString(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d M Y'), $html2);
        $page2->assertSee('dari 6 hari');
    }

    public function test_monthly_recap_matrix_totals(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');

        foreach (['2026-12-07', '2026-12-08'] as $date) {
            Attendance::create([
                'karyawan_id_karyawan' => 'KRY-A',
                'date' => $date,
                'clock_in' => '07:30:00',
                'clock_out' => '16:00:00',
                'status' => 'hadir',
                'source' => 'manual_hr',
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
            // Month filter is the native picker under an Indonesian overlay.
            ->assertSee('type="month"', false)
            ->assertSee('lang="id-ID"', false)
            ->assertSee('value="2026-12"', false)
            ->assertSee('>Des 2026<', false)
            ->assertSee('js-native-month-display', false)
            ->assertViewHas('matrix', function (array $matrix): bool {
                $row = collect($matrix)->first(fn ($r) => $r['employee']->id_karyawan === 'KRY-A');

                return $row !== null
                    && $row['totals']['hadir'] === 2
                    && $row['totals']['alpha'] === 1
                    && $row['percentage'] === 25; // 2 hadir / 8 hari kerja s.d. 9 Des
            });
    }

    public function test_hrd_sp_detail_shows_evidence_and_actions(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-09'), ['KRY-A']
        );
        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $d) {
            Attendance::where('karyawan_id_karyawan', 'KRY-A')->whereDate('date', $d)
                ->update(['is_confirmed' => true, 'confirmed_by' => 'USR-HRD', 'confirmed_at' => now()]);
        }
        app(AttendanceReconciler::class)->detectSpCandidates();
        $sp = SuratPeringatan::sole();

        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.show', $sp))
            ->assertOk()
            ->assertSee('Detail Surat Peringatan')
            ->assertSee('Kandidat')
            ->assertSee('Bukti Kehadiran Periode Alpha')
            ->assertSee('alpha terkonfirmasi HRD')
            ->assertSee('Teruskan ke Legal')
            ->assertSee('Batalkan SP')
            ->assertSee('modalKonfirmasiBatalkan', false)
            ->assertSee('confirmCancelSpButton', false);
    }

    public function test_hrd_can_forward_and_cancel_from_detail_page(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-09')
        );
        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $d) {
            Attendance::where('karyawan_id_karyawan', 'KRY-A')->whereDate('date', $d)
                ->update(['is_confirmed' => true, 'confirmed_by' => 'USR-HRD', 'confirmed_at' => now()]);
        }
        app(AttendanceReconciler::class)->detectSpCandidates();
        $sp = SuratPeringatan::sole();

        // Forwarding assigns an active Legal-position employee.
        Karyawan::create([
            'id_karyawan' => 'KRY-LGL', 'nama' => 'Kevin Legal', 'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1990-01-01', 'tanggal_masuk' => '2020-01-01', 'aktif' => true,
            'no_telepon' => '0812', 'jabatan' => 'Legal', 'divisi_id_divisi' => 'DIV-IT',
        ]);

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.forward', $sp))
            ->assertRedirect();
        $this->assertSame(SuratPeringatan::STATUS_DITERUSKAN_LEGAL, $sp->fresh()->status);

        // A returned SP is decidable again; cancel via the detail form.
        $sp->fresh()->update(['status' => SuratPeringatan::STATUS_KEMBALI_KE_HRD]);
        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.show', $sp))
            ->assertOk()
            ->assertSee('Teruskan Lagi ke Legal');

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.cancel', $sp), ['catatan' => 'salah deteksi'])
            ->assertRedirect();
        $this->assertSame(SuratPeringatan::STATUS_DIBATALKAN, $sp->fresh()->status);
    }

    public function test_hrd_sp_queue_uses_badges_filters_and_detail_links(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-09'), ['KRY-A']
        );
        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $d) {
            Attendance::where('karyawan_id_karyawan', 'KRY-A')->whereDate('date', $d)
                ->update(['is_confirmed' => true, 'confirmed_by' => 'USR-HRD', 'confirmed_at' => now()]);
        }
        app(AttendanceReconciler::class)->detectSpCandidates();
        $sp = SuratPeringatan::sole();

        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.index'))
            ->assertOk()
            ->assertSee('Daftar Surat Peringatan')
            ->assertSee('Kandidat')
            ->assertSee('SP1')
            ->assertSee('Semua status')
            ->assertSee(route('hrd.suratPeringatan.show', $sp), false)
            // Inline cancel form is gone: decisions live on the detail page.
            ->assertDontSee('js-sp-cancel-btn', false);

        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.index', ['q' => 'tidak-ada-nama-ini']))
            ->assertOk()
            ->assertSee('Tidak ada SP pada filter ini');
    }

    public function test_kehadiran_hub_renders_cards_and_no_sidebar_sp_link(): void
    {
        $response = $this->actingAs($this->hrd)
            ->get(route('hrd.kehadiran.hub'))
            ->assertOk()
            ->assertSee('Monitoring Harian')
            ->assertSee('Input Kehadiran')
            ->assertSee('Rekap Bulanan')
            ->assertSee('Surat Peringatan')
            ->assertDontSee('alpha hari ini')
            ->assertSee(route('hrd.daftarKehadiran'), false)
            ->assertSee(route('hrd.lembarKehadiran'), false)
            ->assertSee(route('hrd.rekapKehadiran'), false);

        // Exactly one SP link on the page: the hub card, not a sidebar entry.
        $this->assertSame(1, substr_count($response->getContent(), 'href="'.url('/hrd/surat-peringatan').'"'));
    }

    public function test_page_renders_for_hrd_and_staff_cannot_access(): void
    {
        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran'))
            ->assertOk()
            ->assertSee('Kehadiran Karyawan')
            ->assertSee('Input Kehadiran')
            ->assertSee(route('hrd.lembarKehadiran'), false)
            ->assertDontSee('modalImportFingerprint', false)
            ->assertDontSee('Impor Fingerprint');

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
        $this->actingAs($staff)->post(route('hrd.lembarKehadiran.simpan'), [
            'date' => '2026-12-07',
            'rows' => [['karyawan_id' => 'KRY-A', 'status' => 'hadir']],
        ])->assertRedirect();
        $this->assertDatabaseCount('attendances', 0);
    }

    private function createLegalUser(): User2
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

        return User2::create([
            'id_user' => 'USR-LGL',
            'username' => 'legaluser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-LGL',
        ]);
    }

    private function makeConfirmedCandidate(string $employeeId = 'KRY-A'): SuratPeringatan
    {
        $reconciler = app(AttendanceReconciler::class);
        $reconciler->reconcileRange(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-09'), [$employeeId]);

        $attendances = Attendance::query()
            ->where('karyawan_id_karyawan', $employeeId)
            ->whereDate('date', '>=', '2026-12-07')
            ->whereDate('date', '<=', '2026-12-09')
            ->orderBy('date')
            ->get();

        foreach ($attendances as $attendance) {
            $this->actingAs($this->hrd)
                ->post(route('hrd.kehadiran.confirmAlpha', $attendance))
                ->assertRedirect();
        }

        return SuratPeringatan::query()
            ->where('karyawan_id_karyawan', $employeeId)
            ->latest('id')
            ->firstOrFail();
    }

    private function makePendingIzin(string $id, string $start, string $end, string $jenis = 'Sakit'): SuratIzin
    {
        return SuratIzin::create([
            'id_surat' => $id,
            'karyawan_id_karyawan' => 'KRY-A',
            'tanggal_pengajuan' => $start,
            'jenis_izin' => $jenis,
            'kategori_pengajuan' => $jenis === 'Tahunan' ? 'Cuti' : 'Izin',
            'judul_surat' => 'Pengajuan '.$jenis,
            'tanggal_mulai' => $start,
            'tanggal_selesai' => $end,
            'status' => 'Pending',
            'tahap' => 'hrd',
        ]);
    }

    public function test_unconfirmed_alpha_shows_confirm_action_and_can_be_toggled(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-07'),
            ['KRY-A']
        );
        $attendance = Attendance::where('karyawan_id_karyawan', 'KRY-A')->sole();
        $this->assertFalse($attendance->is_confirmed);

        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertSee('>Aksi</th>', false)
            ->assertSee('Konfirmasi')
            ->assertSee(route('hrd.kehadiran.confirmAlpha', $attendance), false);

        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.confirmAlpha', $attendance))
            ->assertRedirect();

        $attendance->refresh();
        $this->assertTrue($attendance->is_confirmed);
        $this->assertDatabaseHas('attendance_audit_logs', [
            'attendance_id' => $attendance->id,
            'user_id' => 'USR-HRD',
        ]);

        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertSee(route('hrd.kehadiran.cancelConfirmAlpha', $attendance), false)
            ->assertSee('Batalkan');
    }

    public function test_cancelling_alpha_confirmation_returns_forwarded_sp_to_hrd(): void
    {
        $legal = $this->createLegalUser();
        $sp = $this->makeConfirmedCandidate();
        $this->actingAs($this->hrd)->post(route('hrd.suratPeringatan.forward', $sp))->assertRedirect();
        $this->assertSame(SuratPeringatan::STATUS_DITERUSKAN_LEGAL, $sp->fresh()->status);

        $attendance = Attendance::where('karyawan_id_karyawan', 'KRY-A')
            ->whereDate('date', '2026-12-08')
            ->sole();

        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.cancelConfirmAlpha', $attendance))
            ->assertRedirect()
            ->assertSessionHas('success');

        $sp->refresh();
        $this->assertSame(SuratPeringatan::STATUS_KEMBALI_KE_HRD, $sp->status);
        $this->assertStringContainsString('otomatis', (string) $sp->catatan);

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.forward', $sp))
            ->assertStatus(409);
        $this->assertSame(SuratPeringatan::STATUS_KEMBALI_KE_HRD, $sp->fresh()->status);
        $this->assertNotNull($legal);
    }

    public function test_sheet_edit_on_forwarded_sp_returns_it_to_hrd(): void
    {
        $this->createLegalUser();
        $sp = $this->makeConfirmedCandidate();
        $this->actingAs($this->hrd)->post(route('hrd.suratPeringatan.forward', $sp))->assertRedirect();

        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-08',
                'rows' => [['karyawan_id' => 'KRY-A', 'status' => 'hadir', 'clock_in' => '07:30', 'clock_out' => '16:00']],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('hadir', $this->statusOn('2026-12-08'));
        $this->assertSame(SuratPeringatan::STATUS_KEMBALI_KE_HRD, $sp->fresh()->status);
    }

    public function test_approved_izin_returns_forwarded_sp_and_blocks_reforward(): void
    {
        $this->createLegalUser();
        $sp = $this->makeConfirmedCandidate();
        $this->actingAs($this->hrd)->post(route('hrd.suratPeringatan.forward', $sp))->assertRedirect();

        $izin = $this->makePendingIzin('SI-SP1', '2026-12-08', '2026-12-08');

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $izin))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('sakit', $this->statusOn('2026-12-08'));
        $this->assertSame(SuratPeringatan::STATUS_KEMBALI_KE_HRD, $sp->fresh()->status);

        // The list is a plain index now; the invalid-evidence notice lives on
        // the detail page and the forward button is replaced by that warning.
        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.show', $sp))
            ->assertOk()
            ->assertSee('Penerusan dikunci karena bukti alpha tidak lagi valid')
            ->assertDontSee(route('hrd.suratPeringatan.forward', $sp), false);

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.forward', $sp))
            ->assertStatus(409);
    }

    public function test_hrd_approval_rejects_overlapping_approved_leave(): void
    {
        SuratIzin::create([
            'id_surat' => 'SI-EXIST',
            'karyawan_id_karyawan' => 'KRY-A',
            'tanggal_pengajuan' => '2026-12-08',
            'jenis_izin' => 'Sakit',
            'kategori_pengajuan' => 'Izin',
            'judul_surat' => 'Pengajuan Sakit',
            'tanggal_mulai' => '2026-12-08',
            'tanggal_selesai' => '2026-12-08',
            'status' => 'Disetujui',
            'tahap' => 'selesai',
        ]);
        $pending = $this->makePendingIzin('SI-OVERLAP', '2026-12-08', '2026-12-08', 'Tahunan');

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $pending))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('Pending', $pending->fresh()->status);
        $this->assertNull($pending->fresh()->hrd_approved_at);
    }

    public function test_hrd_approval_rolls_back_when_attendance_sync_fails(): void
    {
        $pending = $this->makePendingIzin('SI-FAIL', '2026-12-08', '2026-12-08');

        $this->mock(AttendanceReconciler::class, function ($mock): void {
            $mock->shouldReceive('reconcileRange')->andThrow(new \RuntimeException('sync failed'));
        });

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $pending))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('Pending', $pending->fresh()->status);
        $this->assertNull($pending->fresh()->hrd_approved_at);
        $this->assertNull($this->statusOn('2026-12-08'));
    }

    public function test_staff_cannot_submit_overlapping_leave_request(): void
    {
        $staff = User2::create([
            'id_user' => 'USR-A',
            'username' => 'andiuser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-A',
        ]);
        $this->makePendingIzin('SI-FIRST', '2026-12-08', '2026-12-08');

        $this->actingAs($staff)
            ->post(route('staff.suratIzin.store'), [
                'tanggal_pengajuan' => now()->toDateString(),
                'keperluan' => 'Pribadi',
                'jenis_pengajuan' => 'Sakit',
                'tanggal_mulai' => '2026-12-08',
                'tanggal_selesai' => '2026-12-08',
            ])
            ->assertSessionHasErrors('tanggal_mulai');

        $this->assertSame(1, SuratIzin::count());
    }

    public function test_final_sp_evidence_cannot_be_changed_from_sheet_or_cancel_confirm(): void
    {
        Storage::fake('private');
        $legal = $this->createLegalUser();
        $sp = $this->makeConfirmedCandidate();
        $this->actingAs($this->hrd)->post(route('hrd.suratPeringatan.forward', $sp))->assertRedirect();

        $pdf = UploadedFile::fake()->createWithContent('sp.pdf', '%PDF-1.4 dummy');
        $this->actingAs($legal)
            ->post(route('legal.suratPeringatan.issue', $sp), ['file' => $pdf])
            ->assertRedirect();
        $this->assertSame(SuratPeringatan::STATUS_DITERBITKAN, $sp->fresh()->status);

        $this->actingAs($this->hrd)
            ->post(route('hrd.lembarKehadiran.simpan'), [
                'date' => '2026-12-08',
                'rows' => [['karyawan_id' => 'KRY-A', 'status' => 'hadir']],
            ])
            ->assertSessionHasErrors('rows');
        $this->assertSame('alpha', $this->statusOn('2026-12-08'));

        $attendance = Attendance::where('karyawan_id_karyawan', 'KRY-A')
            ->whereDate('date', '2026-12-08')
            ->sole();
        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.cancelConfirmAlpha', $attendance))
            ->assertStatus(409);
        $this->assertTrue($attendance->fresh()->is_confirmed);
        $this->assertSame(SuratPeringatan::STATUS_DITERBITKAN, $sp->fresh()->status);
    }

    public function test_forward_is_blocked_when_no_active_legal_employee_exists(): void
    {
        $sp = $this->makeConfirmedCandidate();

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.forward', $sp))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(SuratPeringatan::STATUS_KANDIDAT, $sp->fresh()->status);
    }

    public function test_confirm_dialogs_are_safe_for_employee_names_with_apostrophes(): void
    {
        $this->employee->update(['nama' => "Andi O'Connor"]);

        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'),
            Carbon::parse('2026-12-07'),
            ['KRY-A']
        );
        $attendance = Attendance::where('karyawan_id_karyawan', 'KRY-A')->sole();

        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.confirmAlpha', $attendance))
            ->assertRedirect();

        $this->actingAs($this->hrd)
            ->get(route('hrd.daftarKehadiran', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertSee('data-confirm="Batalkan konfirmasi alpha untuk Andi O&#039;Connor? SP yang belum terbit akan dibatalkan/dikembalikan ke HRD."', false)
            ->assertSee('onsubmit="return confirm(this.dataset.confirm)"', false)
            ->assertDontSee("confirm('Batalkan", false);

        $this->actingAs($this->hrd)
            ->get(route('hrd.detailKaryawan', 'KRY-A'))
            ->assertOk()
            ->assertSee('data-confirm="Tandai Andi O&#039;Connor sebagai karyawan keluar? Akun akan dinonaktifkan dan tanggal keluar otomatis diset hari ini."', false)
            ->assertSee('onsubmit="return confirm(this.dataset.confirm);"', false)
            ->assertDontSee("confirm('Tandai", false);
    }
}
