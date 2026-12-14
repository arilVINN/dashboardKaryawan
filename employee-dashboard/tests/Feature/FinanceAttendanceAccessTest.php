<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use App\Services\AttendanceReconciler;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinanceAttendanceAccessTest extends TestCase
{
    use RefreshDatabase;

    private User2 $kadivFinance;

    private User2 $kadivOps;

    private User2 $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'Kadiv'],
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'Staff'],
        ]);

        Divisi::create(['id_divisi' => 'DIV-FIN', 'kode_divisi' => 'FIN', 'nama_divisi' => 'Finance & Accounting', 'status_aktif' => 'Aktif']);
        Divisi::create(['id_divisi' => 'DIV-OPS', 'kode_divisi' => 'OPS', 'nama_divisi' => 'Operasional', 'status_aktif' => 'Aktif']);

        $make = function (string $id, string $nama, string $jabatan, string $divisi) {
            return Karyawan::create([
                'id_karyawan' => $id,
                'nama' => $nama,
                'jenis_kelamin' => 'Laki-laki',
                'tanggal_lahir' => '1990-01-01',
                'tanggal_masuk' => '2020-01-01',
                'aktif' => true,
                'no_telepon' => '0812',
                'jabatan' => $jabatan,
                'divisi_id_divisi' => $divisi,
            ]);
        };

        $make('KRY-A', 'Andi Karyawan', 'Staff', 'DIV-OPS');
        $make('KRY-FIN', 'Bu Sari Finance', 'Kepala Divisi Finance', 'DIV-FIN');
        $make('KRY-KD', 'Kadiv Ops', 'Kepala Divisi', 'DIV-OPS');
        $make('KRY-S', 'Staff User', 'Staff', 'DIV-OPS');

        $this->kadivFinance = User2::create([
            'id_user' => 'USR-FIN',
            'username' => 'finuser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-FIN',
        ]);
        $this->kadivOps = User2::create([
            'id_user' => 'USR-KD',
            'username' => 'kadivops',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-KD',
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

    public function test_kadiv_finance_sees_attendance_read_only(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        Attendance::create([
            'karyawan_id_karyawan' => 'KRY-A',
            'date' => '2026-12-07',
            'clock_in' => '07:30:00',
            'clock_out' => '16:00:00',
            'status' => 'hadir',
            'source' => 'manual_hr',
        ]);
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-09'), ['KRY-A']
        );

        $this->actingAs($this->kadivFinance)
            ->get(route('kadiv.keuangan.kehadiran', ['from' => '2026-12-07', 'to' => '2026-12-09']))
            ->assertOk()
            ->assertSee('Andi Karyawan')
            ->assertSee('Harian')
            // Kadiv sidebar (not the staff one) must wrap the page.
            ->assertSee('Keuangan Perusahaan')
            ->assertDontSee('Kehadiran Saya')
            // No HRD management surface, no SP card for Finance.
            ->assertDontSee('Impor Fingerprint')
            ->assertDontSee('Konfirmasi Alpha')
            ->assertDontSee('Kandidat SP')
            // Filters stay on the finance route.
            ->assertSee(route('kadiv.keuangan.kehadiran'), false)
            ->assertDontSee(route('hrd.daftarKehadiran'), false);
    }

    public function test_kadiv_finance_sees_recap_matrix(): void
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
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-09'), ['KRY-A']
        );

        $this->actingAs($this->kadivFinance)
            ->get(route('kadiv.keuangan.rekapKehadiran', ['month' => '2026-12', 'q' => 'Andi']))
            ->assertOk()
            ->assertSee('Rekap Kehadiran Bulanan')
            ->assertSee('Andi Karyawan')
            ->assertSee('Keuangan Perusahaan')
            ->assertSee(route('kadiv.keuangan.kehadiran'), false)
            ->assertViewHas('matrix', function (array $matrix): bool {
                $row = collect($matrix)->first(fn ($r) => $r['employee']->id_karyawan === 'KRY-A');

                return $row !== null && $row['totals']['hadir'] === 2 && $row['totals']['alpha'] === 1;
            });
    }

    public function test_sidebar_links_only_for_kadiv_finance(): void
    {
        $this->actingAs($this->kadivFinance)
            ->get(route('kadiv.dashboard'))
            ->assertOk()
            // One consolidated entry, in the main nav (not the Keuangan group).
            ->assertSee(route('kadiv.keuangan.kehadiran'), false)
            ->assertDontSee(route('kadiv.keuangan.rekapKehadiran'), false)
            ->assertSee('Kehadiran');

        $this->actingAs($this->kadivOps)
            ->get(route('kadiv.dashboard'))
            ->assertOk()
            ->assertDontSee(route('kadiv.keuangan.kehadiran'), false);
    }

    public function test_non_finance_users_are_denied(): void
    {
        $this->actingAs($this->kadivOps)->get(route('kadiv.keuangan.kehadiran'))->assertRedirect();
        $this->actingAs($this->kadivOps)->get(route('kadiv.keuangan.rekapKehadiran'))->assertRedirect();
        $this->actingAs($this->staff)->get(route('kadiv.keuangan.kehadiran'))->assertRedirect();
    }
}
