<?php

namespace Database\Seeders;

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
        $this->call([
            RoleSeeder::class,
            DivisionHierarchySeeder::class,
            HolidaySeeder::class,
            ContentTypeSeeder::class,
            ContentPillarSeeder::class,
            ContentAccountSeeder::class,
            CoaSeeder::class,
        ]);
    }
}
