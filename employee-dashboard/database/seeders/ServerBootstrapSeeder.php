<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Data dasar untuk instalasi server/produksi.
 *
 * Membuat role, struktur divisi, hari libur, opsi kalender konten, dan chart of
 * accounts. Tidak membuat akun karyawan demo — akun asli dibuat lewat HRD UI
 * setelah superadmin pertama dibuat dengan `php artisan superadmin:create`.
 */
class ServerBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'RL001' => 'staff',
            'RL002' => 'kadiv',
            'RL003' => 'hrd',
            'RL004' => 'direktur',
            'RL005' => 'superadmin',
        ];

        foreach ($roles as $id => $name) {
            Role::firstOrCreate(['id_role' => $id], ['nama_role' => $name]);
        }

        $this->call([
            DivisionHierarchySeeder::class,
            HolidaySeeder::class,
            ContentTypeSeeder::class,
            ContentPillarSeeder::class,
            ContentAccountSeeder::class,
            CoaSeeder::class,
        ]);
    }
}
