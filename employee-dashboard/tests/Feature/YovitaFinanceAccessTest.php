<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class YovitaFinanceAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_yovita_staff_has_finance_access_while_other_staff_do_not(): void
    {
        $roleStaff = Role::create(['id_role' => 'RL001', 'nama_role' => 'staff']);
        $divPj = Divisi::create([
            'id_divisi' => 'DV008',
            'kode_divisi' => 'PJ',
            'nama_divisi' => 'Publikasi Jurnal',
            'status_aktif' => 'Aktif',
        ]);

        Karyawan::create([
            'id_karyawan' => 'KR013',
            'nama' => 'Yovita',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => $divPj->id_divisi,
            'status_aktif' => 'Aktif',
        ]);
        $yovita = User2::create([
            'id_user' => 'US013',
            'username' => 'yovita',
            'password' => Hash::make('pass013'),
            'role_id_role' => $roleStaff->id_role,
            'karyawan_id_karyawan' => 'KR013',
        ]);

        Karyawan::create([
            'id_karyawan' => 'KR019',
            'nama' => 'Eko',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Staff',
            'divisi_id_divisi' => $divPj->id_divisi,
            'status_aktif' => 'Aktif',
        ]);
        $otherStaff = User2::create([
            'id_user' => 'US019',
            'username' => 'eko',
            'password' => Hash::make('pass019'),
            'role_id_role' => $roleStaff->id_role,
            'karyawan_id_karyawan' => 'KR019',
        ]);

        // Yovita sees Keuangan Perusahaan on her staff dashboard and can open finance routes
        $this->actingAs($yovita)
            ->get('/')
            ->assertOk()
            ->assertSee('Keuangan Perusahaan');

        $this->actingAs($yovita)
            ->get('/kadiv/keuangan')
            ->assertOk();

        $this->actingAs($yovita)
            ->get('/kadiv/keuangan/jurnal-umum')
            ->assertOk();

        // Other staff still cannot see or access finance
        $this->actingAs($otherStaff)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Keuangan Perusahaan');

        $this->actingAs($otherStaff)
            ->get('/kadiv/keuangan')
            ->assertRedirect(route('dashboard'));
    }
}
