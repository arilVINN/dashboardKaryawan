<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StaffAttendanceRecapTest extends TestCase
{
    use RefreshDatabase;

    private User2 $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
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

        $this->staff = User2::create([
            'id_user' => 'USR-S',
            'username' => 'staffuser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-S',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(null);
        parent::tearDown();
    }

    public function test_dashboard_has_no_self_service_punch_widget(): void
    {
        $this->actingAs($this->staff)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Absensi Hari Ini');

        // Punch endpoints were removed with the widget.
        $this->assertFalse(Route::has('staff.kehadiran.masuk'));
        $this->actingAs($this->staff)
            ->post('/staff/kehadiran/masuk')
            ->assertStatus(405);
    }

    public function test_recap_shows_own_attendance_only(): void
    {
        Attendance::create([
            'karyawan_id_karyawan' => 'KRY-S',
            'date' => '2026-12-07',
            'clock_in' => '07:30:00',
            'clock_out' => '16:00:00',
            'status' => 'hadir',
            'source' => 'manual_hr',
            'keterangan' => 'cek milikku',
        ]);
        Attendance::create([
            'karyawan_id_karyawan' => 'KRY-O',
            'date' => '2026-12-07',
            'clock_in' => '07:30:00',
            'status' => 'hadir',
            'source' => 'manual_hr',
            'keterangan' => 'milik orang lain',
        ]);

        $this->actingAs($this->staff)
            ->get(route('staff.kehadiran.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Kehadiran Saya')
            ->assertSee('cek milikku')
            ->assertDontSee('milik orang lain');
    }

    public function test_recap_includes_last_day_of_month(): void
    {
        Attendance::create([
            'karyawan_id_karyawan' => 'KRY-S',
            'date' => '2026-12-31',
            'status' => 'alpha',
            'source' => 'manual_hr',
            'is_confirmed' => true,
        ]);

        $this->actingAs($this->staff)
            ->get(route('staff.kehadiran.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee(Carbon::parse('2026-12-31')->locale('id')->translatedFormat('l, d F Y'));
    }
}
