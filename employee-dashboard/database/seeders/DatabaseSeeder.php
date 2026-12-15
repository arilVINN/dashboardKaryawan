<?php

namespace Database\Seeders;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Pesan;
use App\Models\User2;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles, struktur divisi, dan akun karyawan
        $this->call([
            RoleSeeder::class,
            DivisionHierarchySeeder::class,
            KaryawanTerbaruSeeder::class,
        ]);

        // 2. Data pendukung lainnya
        $this->call([
            ArsipPusatDataSeeder::class,
            HolidaySeeder::class,
            ContentTypeSeeder::class,
            ContentPillarSeeder::class,
            ContentAccountSeeder::class,
            JurnalUmumSeeder::class,
            StrukturOrganisasiSeeder::class,
        ]);

        // 3. Pesan Broadcast dari testadmin ke semua akun
        $testadmin = User2::where('username', 'testadmin')->first();
        if ($testadmin) {
            $recipients = User2::where('id_user', '!=', $testadmin->id_user)->get();
            $counter = 1;
            foreach ($recipients as $recipient) {
                Pesan::firstOrCreate(
                    [
                        'pengirim_id_user' => $testadmin->id_user,
                        'penerima_id_user' => $recipient->id_user,
                        'judul_pesan' => 'testing',
                    ],
                    [
                        'id_pesan' => sprintf('PSN%04d%s', $counter++, strtoupper(Str::random(6))),
                        'deskripsi' => 'tolong coba ke page todo harian lalu tulis todo harian dan masukan file atau isi link atau catatan. terimakasih.',
                        'tipe' => 'pesan',
                        'tanggal_pesan' => now()->toDateString(),
                        'tugas_id_tugas' => null,
                        'tugas_karyawan_id_karyawan' => null,
                        'balasan_dari_id_pesan' => null,
                        'link_lampiran' => null,
                        'file_lampiran' => null,
                    ]
                );
            }
            $this->command?->info("Berhasil mengirim pesan broadcast dari testadmin ke {$recipients->count()} akun!");
        }
    }
}
