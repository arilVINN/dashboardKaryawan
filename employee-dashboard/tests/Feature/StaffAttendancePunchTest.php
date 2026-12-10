<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceImport;
use App\Models\AttendancePunch;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\Role;
use App\Models\User2;
use App\Services\AttendanceReconciler;
use App\Services\FingerprintAttendanceImporter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAttendancePunchTest extends TestCase
{
    use RefreshDatabase;

    private User2 $staff;

    private User2 $hrd;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'attendance.geofence.latitude' => -6.2,
            'attendance.geofence.longitude' => 106.8,
            'attendance.geofence.radius_m' => 100,
        ]);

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

        Karyawan::create([
            'id_karyawan' => 'KRY-S',
            'fingerprint_id' => '201',
            'nama' => 'Staff User',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => 'DIV-IT',
        ]);
        Karyawan::create([
            'id_karyawan' => 'KRY-O',
            'nama' => 'Orang Lain',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => 'DIV-IT',
        ]);
        Karyawan::create([
            'id_karyawan' => 'KRY-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '1990-01-01',
            'tanggal_masuk' => '2020-01-01',
            'aktif' => true,
            'no_telepon' => '0812',
            'jabatan' => 'HRD',
            'divisi_id_divisi' => 'DIV-IT',
        ]);

        $this->staff = User2::create([
            'id_user' => 'USR-S',
            'username' => 'staffuser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-S',
        ]);
        $this->hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrduser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'KRY-HRD',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(null);
        parent::tearDown();
    }

    private function attendanceOn(string $date, string $karyawanId = 'KRY-S'): ?Attendance
    {
        return Attendance::query()
            ->where('karyawan_id_karyawan', $karyawanId)
            ->whereDate('date', $date)
            ->first();
    }

    public function test_check_in_on_time_and_check_out_are_recorded(): void
    {
        Carbon::setTestNow('2026-12-07 07:40:00');

        $this->actingAs($this->staff)
            ->post(route('staff.kehadiran.masuk'), ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 5])
            ->assertRedirect()
            ->assertSessionHas('success');

        $inPunch = AttendancePunch::sole();
        $this->assertNotNull($inPunch->ip_address);
        $this->assertNotNull($inPunch->user_agent);

        $attendance = $this->attendanceOn('2026-12-07');
        $this->assertSame('hadir', $attendance?->status);
        $this->assertSame('web', $attendance?->source);
        $this->assertSame('07:40:00', substr((string) $attendance?->clock_in, 0, 8));
        $this->assertSame(0, $attendance?->distance_m);

        Carbon::setTestNow('2026-12-07 16:05:00');
        $this->actingAs($this->staff)
            ->post(route('staff.kehadiran.pulang'), ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 5])
            ->assertRedirect()
            ->assertSessionHas('success');

        $attendance->refresh();
        $this->assertSame('16:05:00', substr((string) $attendance->clock_out, 0, 8));
        $this->assertSame(2, AttendancePunch::count());
    }

    public function test_late_check_in_after_threshold_is_terlambat(): void
    {
        Carbon::setTestNow('2026-12-07 07:46:00');

        $this->actingAs($this->staff)->post(route('staff.kehadiran.masuk'), ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 10])->assertSessionHas('success');

        $attendance = $this->attendanceOn('2026-12-07');
        $this->assertSame('terlambat', $attendance?->status);
        $this->assertSame(1, $attendance?->late_minutes);
    }

    public function test_double_check_in_and_check_out_without_check_in_are_rejected(): void
    {
        Carbon::setTestNow('2026-12-07 07:40:00');
        $coords = ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 10];
        $this->actingAs($this->staff)->post(route('staff.kehadiran.masuk'), $coords)->assertSessionHas('success');
        $this->actingAs($this->staff)->post(route('staff.kehadiran.masuk'), $coords)->assertSessionHas('error');
        $this->assertSame(1, AttendancePunch::where('type', 'in')->count());

        Carbon::setTestNow('2026-12-08 16:00:00');
        $this->actingAs($this->staff)->post(route('staff.kehadiran.pulang'), $coords)->assertSessionHas('error');
        $this->assertSame(0, AttendancePunch::where('type', 'out')->count());
    }

    public function test_outside_geofence_is_accepted_but_flagged(): void
    {
        Carbon::setTestNow('2026-12-07 07:40:00');

        $this->actingAs($this->staff)
            ->post(route('staff.kehadiran.masuk'), ['latitude' => -6.3, 'longitude' => 106.9, 'accuracy_m' => 10])
            ->assertSessionHas('success');

        $attendance = $this->attendanceOn('2026-12-07');
        $this->assertTrue($attendance?->outside_geofence);
        $this->assertGreaterThan(1000, $attendance?->distance_m);
    }

    public function test_employee_cannot_punch_for_someone_else(): void
    {
        Carbon::setTestNow('2026-12-07 07:40:00');

        $this->actingAs($this->staff)
            ->post(route('staff.kehadiran.masuk'), ['karyawan_id' => 'KRY-O', 'latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 10])
            ->assertSessionHas('success');

        $this->assertSame(1, AttendancePunch::where('karyawan_id_karyawan', 'KRY-S')->count());
        $this->assertSame(0, AttendancePunch::where('karyawan_id_karyawan', 'KRY-O')->count());
    }

    public function test_web_punch_takes_precedence_over_fingerprint_times(): void
    {
        $import = AttendanceImport::create(['file_name' => 'absen.csv', 'uploaded_by' => 'USR-HRD']);
        app(FingerprintAttendanceImporter::class)->importRows([
            ['pin' => '201', 'date' => '2026-12-09', 'in' => '07:30:00', 'out' => '16:00:00'],
        ], $import);
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-09'), Carbon::parse('2026-12-09'), ['KRY-S']
        );
        $this->assertSame('hadir', $this->attendanceOn('2026-12-09')?->status);
        $this->assertSame('fingerprint', $this->attendanceOn('2026-12-09')?->source);

        Carbon::setTestNow('2026-12-09 07:50:00');
        $this->actingAs($this->staff)->post(route('staff.kehadiran.masuk'), ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 10])->assertSessionHas('success');

        $attendance = $this->attendanceOn('2026-12-09');
        $this->assertSame('07:50:00', substr((string) $attendance?->clock_in, 0, 8));
        $this->assertSame('terlambat', $attendance?->status);
        $this->assertSame('web', $attendance?->source);
    }

    public function test_hr_manual_input_and_staff_denied(): void
    {
        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.manual'), [
                'karyawan_id' => 'KRY-S',
                'date' => '2026-12-08',
                'clock_in' => '07:30',
                'note' => 'konfirmasi atasan',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $attendance = $this->attendanceOn('2026-12-08');
        $this->assertSame('hadir', $attendance?->status);
        $this->assertSame('manual_hr', $attendance?->source);
        $this->assertTrue(
            Notifikasi::where('user_id_user', 'USR-S')
                ->where('judul_notifikasi', 'Absensi manual dicatat HRD')
                ->exists(),
            'Karyawan menerima notifikasi absensi manual'
        );

        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.override', $attendance), ['status' => 'terlambat', 'note' => 'koreksi jam'])
            ->assertRedirect();
        $this->assertTrue(
            Notifikasi::where('user_id_user', 'USR-S')
                ->where('judul_notifikasi', 'Status kehadiran diubah HRD')
                ->exists(),
            'Karyawan menerima notifikasi override status'
        );

        $this->actingAs($this->staff)
            ->post(route('hrd.kehadiran.manual'), [
                'karyawan_id' => 'KRY-S',
                'date' => '2026-12-10',
                'clock_in' => '07:30',
                'note' => 'tidak boleh',
            ])
            ->assertRedirect();
        $this->assertSame(0, AttendancePunch::whereDate('occurred_at', '2026-12-10')->count());
    }

    public function test_punch_without_location_records_and_is_flagged(): void
    {
        Carbon::setTestNow('2026-12-07 07:40:00');

        // Device/browser could not supply coordinates: the punch must still
        // record, and the day is flagged "Tanpa lokasi" for HRD.
        $this->actingAs($this->staff)
            ->post(route('staff.kehadiran.masuk'))
            ->assertSessionHas('success');

        $this->assertSame(1, AttendancePunch::count());
        $this->assertNull(AttendancePunch::sole()->latitude);

        $attendance = $this->attendanceOn('2026-12-07');
        $this->assertSame('hadir', $attendance?->status);
        $this->assertTrue($attendance?->has_missing_location);
    }

    public function test_low_accuracy_punch_is_flagged_not_missing(): void
    {
        Carbon::setTestNow('2026-12-07 07:40:00');

        $this->actingAs($this->staff)
            ->post(route('staff.kehadiran.masuk'), ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 250])
            ->assertSessionHas('success');

        $attendance = $this->attendanceOn('2026-12-07');
        $this->assertTrue($attendance?->has_low_accuracy);
        $this->assertFalse($attendance?->has_missing_location);
    }

    public function test_recap_page_shows_own_attendance_only(): void
    {
        Carbon::setTestNow('2026-12-07 07:40:00');
        $this->actingAs($this->staff)
            ->post(route('staff.kehadiran.masuk'), ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy_m' => 10])
            ->assertSessionHas('success');

        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.manual'), [
                'karyawan_id' => 'KRY-S',
                'date' => '2026-12-08',
                'clock_in' => '07:30',
                'note' => 'cek manual bagianku',
            ])->assertSessionHas('success');
        $this->actingAs($this->hrd)
            ->post(route('hrd.kehadiran.manual'), [
                'karyawan_id' => 'KRY-O',
                'date' => '2026-12-08',
                'clock_in' => '07:30',
                'note' => 'orang lain',
            ])->assertSessionHas('success');

        $this->actingAs($this->staff)
            ->get(route('staff.kehadiran.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Kehadiran Saya')
            ->assertSee('cek manual bagianku')
            ->assertDontSee('orang lain');
    }

    public function test_recap_includes_last_day_of_month(): void
    {
        Carbon::setTestNow('2026-12-31 08:00:00');
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-31'),
            Carbon::parse('2026-12-31'),
            ['KRY-S']
        );
        $this->assertSame('alpha', $this->attendanceOn('2026-12-31')?->status);

        $this->actingAs($this->staff)
            ->get(route('staff.kehadiran.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee(Carbon::parse('2026-12-31')->locale('id')->translatedFormat('l, d F Y'));
    }

    public function test_staff_dashboard_shows_attendance_widget(): void
    {
        $this->actingAs($this->staff)
            ->get('/')
            ->assertOk()
            ->assertSee('Absensi Hari Ini');
    }
}
