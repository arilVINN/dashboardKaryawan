<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Pesan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotifyHrdInactiveStaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_sends_pesan_to_hrd_for_inactive_staff_and_avoids_duplicates(): void
    {
        Role::create(['id_role' => 'RL001', 'nama_role' => 'staff']);
        Role::create(['id_role' => 'RL003', 'nama_role' => 'hrd']);
        Role::create(['id_role' => 'RL005', 'nama_role' => 'superadmin']);

        Divisi::create([
            'id_divisi' => 'DV001',
            'kode_divisi' => 'OPS',
            'nama_divisi' => 'Operasional',
            'status_aktif' => 'Aktif',
        ]);

        // Superadmin sender
        Karyawan::create([
            'id_karyawan' => 'KR000',
            'nama' => 'Test Admin',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Superadmin',
            'divisi_id_divisi' => 'DV001',
            'status_aktif' => 'Aktif',
        ]);
        User2::create([
            'id_user' => 'US000',
            'username' => 'testadmin',
            'password' => Hash::make('pass010'),
            'role_id_role' => 'RL005',
            'karyawan_id_karyawan' => 'KR000',
        ]);

        // HRD recipients: via & agnes
        foreach ([['KR001', 'US001', 'Via', 'via'], ['KR002', 'US002', 'Agnes', 'agnes']] as [$krId, $usId, $nama, $username]) {
            Karyawan::create([
                'id_karyawan' => $krId,
                'nama' => $nama,
                'jenis_kelamin' => 'Perempuan',
                'jabatan' => 'HRD',
                'divisi_id_divisi' => 'DV001',
                'status_aktif' => 'Aktif',
            ]);
            User2::create([
                'id_user' => $usId,
                'username' => $username,
                'password' => Hash::make('pass123'),
                'role_id_role' => 'RL003',
                'karyawan_id_karyawan' => $krId,
            ]);
        }

        // Inactive staff (last login 10 days ago)
        Karyawan::create([
            'id_karyawan' => 'KR003',
            'nama' => 'Yovita',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => 'DV001',
            'status_aktif' => 'Aktif',
        ]);
        User2::create([
            'id_user' => 'US003',
            'username' => 'yovita',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'RL001',
            'karyawan_id_karyawan' => 'KR003',
            'last_login_at' => now()->subDays(10),
        ]);

        // Active staff (logged in 1 day ago)
        Karyawan::create([
            'id_karyawan' => 'KR004',
            'nama' => 'Kevin',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => 'DV001',
            'status_aktif' => 'Aktif',
        ]);
        User2::create([
            'id_user' => 'US004',
            'username' => 'kevin',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'RL001',
            'karyawan_id_karyawan' => 'KR004',
            'last_login_at' => now()->subDay(),
        ]);

        $this->artisan('hrd:notify-inactive-staff')->assertExitCode(0);

        $this->assertSame(2, Pesan::count());
        $pesanVia = Pesan::where('penerima_id_user', 'US001')->first();
        $this->assertNotNull($pesanVia);
        $this->assertSame('pesan', $pesanVia->tipe);
        $this->assertStringContainsString('[Peringatan Login]', $pesanVia->judul_pesan);
        $this->assertStringContainsString('Yovita', $pesanVia->deskripsi);
        $this->assertStringNotContainsString('Kevin', $pesanVia->deskripsi);

        // Running again on the same day must not create duplicate messages
        $this->artisan('hrd:notify-inactive-staff')->assertExitCode(0);
        $this->assertSame(2, Pesan::count());
    }
}
