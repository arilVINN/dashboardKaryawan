<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Holiday;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use App\Services\NationalHolidayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KalenderHolidayTest extends TestCase
{
    use RefreshDatabase;

    private User2 $staff;

    private User2 $kadiv;

    private User2 $hrd;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'staff'],
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'kadiv'],
            ['id_role' => 'ROLE-HRD', 'nama_role' => 'hrd'],
        ]);

        Divisi::create([
            'id_divisi' => 'DIV-IT',
            'kode_divisi' => 'IT',
            'nama_divisi' => 'Teknologi Informasi',
            'status_aktif' => 'Aktif',
        ]);

        foreach ([
            ['KRY-CAL-STAFF', 'Staff Kalender'],
            ['KRY-CAL-KADIV', 'Kadiv Kalender'],
            ['KRY-CAL-HRD', 'HRD Kalender'],
        ] as [$employeeId, $name]) {
            Karyawan::create([
                'id_karyawan' => $employeeId,
                'nama' => $name,
                'jenis_kelamin' => 'Laki-laki',
                'tanggal_lahir' => '1995-01-01',
                'tanggal_masuk' => '2026-01-01',
                'no_telepon' => '0812',
                'jabatan' => 'Staff',
                'divisi_id_divisi' => 'DIV-IT',
            ]);
        }

        $this->staff = User2::create([
            'id_user' => 'USR-CAL-STAFF',
            'username' => 'calstaff',
            'password' => 'password',
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-CAL-STAFF',
        ]);

        $this->kadiv = User2::create([
            'id_user' => 'USR-CAL-KADIV',
            'username' => 'calkadiv',
            'password' => 'password',
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => 'KRY-CAL-KADIV',
        ]);

        $this->hrd = User2::create([
            'id_user' => 'USR-CAL-HRD',
            'username' => 'calhrd',
            'password' => 'password',
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'KRY-CAL-HRD',
        ]);
    }

    public function test_holiday_events_are_included_in_all_calendar_endpoints(): void
    {
        $national = Holiday::create([
            'date' => '2026-12-25',
            'name' => 'Hari Raya Natal',
            'type' => Holiday::TYPE_NATIONAL,
            'source' => 'api',
        ]);
        $jointLeave = Holiday::create([
            'date' => '2026-12-24',
            'name' => 'Cuti Bersama Natal',
            'type' => Holiday::TYPE_JOINT_LEAVE,
            'source' => 'api',
        ]);
        Holiday::create([
            'date' => '2026-12-26',
            'name' => 'Bukan Hari Libur',
            'type' => 'observance',
            'source' => 'api',
        ]);
        Holiday::create([
            'date' => '2027-01-01',
            'name' => 'Tahun Baru 2027',
            'type' => Holiday::TYPE_NATIONAL,
            'source' => 'api',
        ]);

        $endpoints = [
            [$this->staff, '/kalender/data'],
            [$this->staff, '/kalender/events'],
            [$this->kadiv, '/kadiv/kalender/data'],
            [$this->kadiv, '/kadiv/kalender/events'],
            [$this->hrd, '/hrd/kalender/data'],
            [$this->hrd, '/hrd/kalender/events'],
        ];

        foreach ($endpoints as [$user, $url]) {
            $response = $this->actingAs($user)
                ->getJson($url.'?start=2026-12-01&end=2026-12-31')
                ->assertOk();

            $holidays = collect($response->json('data'))
                ->filter(fn (array $event) => ($event['extendedProps']['type'] ?? null) === 'holiday')
                ->keyBy('id');

            $this->assertCount(2, $holidays, $url);

            $natal = $holidays->get('HOLIDAY-'.$national->id);
            $this->assertNotNull($natal, $url);
            $this->assertSame('Hari Raya Natal', $natal['title']);
            $this->assertSame('2026-12-25', $natal['start']);
            $this->assertTrue($natal['allDay']);
            $this->assertSame('Libur Nasional', $natal['extendedProps']['type_label']);
            $this->assertSame('Hari Libur', $natal['extendedProps']['divisi_nama']);
            $this->assertSame('#F4F1E6', $natal['backgroundColor']);

            $cuti = $holidays->get('HOLIDAY-'.$jointLeave->id);
            $this->assertNotNull($cuti, $url);
            $this->assertSame('Cuti Bersama', $cuti['extendedProps']['type_label']);

            $this->assertFalse($holidays->contains('title', 'Bukan Hari Libur'), $url);
            $this->assertFalse($holidays->contains('title', 'Tahun Baru 2027'), $url);
        }
    }

    public function test_calendar_lazily_syncs_holidays_for_the_visible_years(): void
    {
        Cache::flush();
        config([
            'services.holiday.auto_sync' => true,
            'services.holiday.include_joint_leave' => false,
            'services.holiday.timeout' => 2,
        ]);

        Http::fake([
            '*data-libur*' => Http::response([
                'libur_nasional' => [
                    ['date' => '2030-01-01', 'name' => 'Tahun Baru 2030'],
                ],
                'cuti_bersama' => [],
            ]),
        ]);

        $response = $this->actingAs($this->staff)
            ->getJson('/kalender/data?start=2030-01-01&end=2030-01-31')
            ->assertOk();

        $this->assertDatabaseHas('holidays', [
            'date' => '2030-01-01',
            'name' => 'Tahun Baru 2030',
            'source' => 'api',
        ]);

        $holiday = collect($response->json('data'))
            ->first(fn (array $event) => ($event['extendedProps']['type'] ?? null) === 'holiday');

        $this->assertNotNull($holiday);
        $this->assertSame('Tahun Baru 2030', $holiday['title']);
    }

    public function test_manual_holidays_survive_api_sync(): void
    {
        config([
            'services.holiday.auto_sync' => true,
            'services.holiday.include_joint_leave' => false,
            'services.holiday.timeout' => 2,
        ]);

        Holiday::create([
            'date' => '2031-02-02',
            'name' => 'Libur Manual',
            'type' => Holiday::TYPE_NATIONAL,
            'source' => 'manual',
        ]);

        Http::fake([
            '*data-libur*' => Http::response([
                'libur_nasional' => [
                    ['date' => '2031-01-01', 'name' => 'Tahun Baru 2031'],
                ],
                'cuti_bersama' => [],
            ]),
        ]);

        app(NationalHolidayService::class)->syncYear(2031);

        $this->assertTrue(
            Holiday::whereDate('date', '2031-02-02')
                ->where('name', 'Libur Manual')
                ->where('source', 'manual')
                ->exists()
        );
        $this->assertDatabaseHas('holidays', [
            'date' => '2031-01-01',
            'name' => 'Tahun Baru 2031',
            'source' => 'api',
        ]);
    }

    public function test_scheduled_holiday_sync_respects_auto_sync_flag(): void
    {
        config(['services.holiday.auto_sync' => false]);
        Http::fake();

        $this->artisan('holidays:sync', ['--years' => 1])->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_calendar_views_include_holiday_event_handling(): void
    {
        foreach ([
            [$this->staff, '/kalender'],
            [$this->kadiv, '/kadiv/kalender'],
            [$this->hrd, '/hrd/kalender'],
        ] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee("props.type === 'holiday'", false)
                ->assertSee('buildDayPopoverHolidayHtml', false);
        }
    }
}
