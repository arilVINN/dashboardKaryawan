<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Pesan;
use App\Models\Role;
use App\Models\Tugas;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnreadBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $krId, string $usId, string $roleId, string $roleName, string $username): User2
    {
        Role::firstOrCreate(['id_role' => $roleId], ['nama_role' => $roleName]);
        Divisi::firstOrCreate(
            ['id_divisi' => 'DV001'],
            ['kode_divisi' => 'OPS', 'nama_divisi' => 'Operasional', 'status_aktif' => 'Aktif']
        );

        Karyawan::create([
            'id_karyawan' => $krId,
            'nama' => ucfirst($username),
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => ucfirst($roleName),
            'divisi_id_divisi' => 'DV001',
            'status_aktif' => 'Aktif',
        ]);

        return User2::create([
            'id_user' => $usId,
            'username' => $username,
            'password' => Hash::make('pass123'),
            'role_id_role' => $roleId,
            'karyawan_id_karyawan' => $krId,
        ]);
    }

    public function test_staff_sees_red_dot_for_new_pesan_and_tugas_until_visiting_pages(): void
    {
        $sender = $this->createUser('KR001', 'US001', 'RL002', 'kadiv', 'yemima');
        $staff = $this->createUser('KR002', 'US002', 'RL001', 'staff', 'kevin');

        // Initially no pesan/tugas -> no red dot on dashboard
        $this->actingAs($staff)
            ->get('/')
            ->assertOk()
            ->assertDontSee('bg-red-500', false);

        // Create new Pesan and Tugas for staff
        Pesan::create([
            'id_pesan' => 'PSN0001TEST',
            'judul_pesan' => 'Pesan Baru',
            'deskripsi' => 'Halo',
            'tipe' => 'pesan',
            'tanggal_pesan' => now()->toDateString(),
            'pengirim_id_user' => $sender->id_user,
            'penerima_id_user' => $staff->id_user,
        ]);

        Tugas::create([
            'id_tugas' => 'TGS0001TEST',
            'judul_tugas' => 'Tugas Baru',
            'deskripsi' => 'Kerjakan',
            'tanggal_dibuat' => now()->toDateString(),
            'deadline' => now()->addDays(2),
            'status' => 'Belum Dikerjakan',
            'karyawan_id_karyawan' => $staff->karyawan_id_karyawan,
        ]);

        // Dashboard now shows red dot
        $this->actingAs($staff)
            ->get('/')
            ->assertOk()
            ->assertSee('bg-red-500', false);

        // Visiting /tugas marks tugas_seen_at; /pesan still has unread dot
        $this->actingAs($staff)
            ->get('/tugas')
            ->assertOk()
            ->assertSee('bg-red-500', false);

        // Visiting /pesan marks pesan_seen_at; now no red dot remains
        $this->actingAs($staff)
            ->get('/pesan')
            ->assertOk()
            ->assertDontSee('bg-red-500', false);

        $staff->refresh();
        $this->assertNotNull($staff->tugas_seen_at);
        $this->assertNotNull($staff->pesan_seen_at);
    }

    public function test_hrd_sees_red_dot_for_new_pesan_and_clears_on_hrd_pesan_page(): void
    {
        $sender = $this->createUser('KR010', 'US010', 'RL005', 'superadmin', 'testadmin');
        $hrd = $this->createUser('KR011', 'US011', 'RL003', 'hrd', 'via');

        Pesan::create([
            'id_pesan' => 'PSN0002TEST',
            'judul_pesan' => '[Peringatan Login] Test',
            'deskripsi' => 'Info',
            'tipe' => 'pesan',
            'tanggal_pesan' => now()->toDateString(),
            'pengirim_id_user' => $sender->id_user,
            'penerima_id_user' => $hrd->id_user,
        ]);

        $this->actingAs($hrd)
            ->get('/hrd/dashboard')
            ->assertOk()
            ->assertSee('bg-red-500', false);

        $this->actingAs($hrd)
            ->get('/hrd/pesan')
            ->assertOk()
            ->assertDontSee('bg-red-500', false);

        $hrd->refresh();
        $this->assertNotNull($hrd->pesan_seen_at);
    }
}
