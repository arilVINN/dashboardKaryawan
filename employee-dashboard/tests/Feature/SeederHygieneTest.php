<?php

namespace Tests\Feature;

use App\Models\ContentAccount;
use App\Models\Divisi;
use App\Models\Holiday;
use App\Models\Karyawan;
use App\Models\Pesan;
use App\Models\Role;
use App\Models\TowerDatabase;
use App\Models\User2;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EmployeeTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederHygieneTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_for_master_data_and_demo_broadcasts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $counts = [
            'roles' => Role::count(),
            'divisions' => Divisi::count(),
            'employees' => Karyawan::count(),
            'users' => User2::count(),
            'tower' => TowerDatabase::count(),
            'messages' => Pesan::count(),
            'holidays' => Holiday::count(),
            'accounts' => ContentAccount::count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts['roles'], Role::count());
        $this->assertSame($counts['divisions'], Divisi::count());
        $this->assertSame($counts['employees'], Karyawan::count());
        $this->assertSame($counts['users'], User2::count());
        $this->assertSame($counts['tower'], TowerDatabase::count());
        $this->assertSame($counts['messages'], Pesan::count());
        $this->assertSame($counts['holidays'], Holiday::count());
        $this->assertSame($counts['accounts'], ContentAccount::count());
    }

    public function test_employee_template_seeder_does_not_create_stale_demo_accounts(): void
    {
        $this->seed(EmployeeTemplateSeeder::class);

        $this->assertSame(0, Karyawan::count());
        $this->assertSame(0, User2::count());
    }
}
