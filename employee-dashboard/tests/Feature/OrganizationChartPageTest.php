<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Database\Seeders\StrukturOrganisasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrganizationChartPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_hrd_can_view_organization_chart_from_sidebar_route(): void
    {
        Role::create(['id_role' => 'ROLE-HRD', 'nama_role' => 'HRD']);
        Divisi::create([
            'id_divisi' => 'DIV-HR',
            'kode_divisi' => 'HR',
            'nama_divisi' => 'Human Resources',
            'status_aktif' => 'Aktif',
        ]);
        Karyawan::create([
            'id_karyawan' => 'EMP-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'HRD Manager',
            'divisi_id_divisi' => 'DIV-HR',
        ]);
        $hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrd',
            'password' => Hash::make('password'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'EMP-HRD',
        ]);

        $this->seed(StrukturOrganisasiSeeder::class);

        $this->actingAs($hrd)
            ->get('/hrd/strukturOrganisasi')
            ->assertOk()
            ->assertSee('Struktur Organisasi')
            ->assertSee('Profil Anggota')
            ->assertSee('Email')
            ->assertSee('data-employee=', false)
            ->assertSee('/hrd/strukturOrganisasi', false);
    }

    public function test_non_hrd_cannot_view_hrd_organization_chart(): void
    {
        $this->get('/hrd/strukturOrganisasi')->assertRedirect('/login');
    }

    public function test_executive_division_is_used_for_profile_without_rendering_a_duplicate_card(): void
    {
        Role::create(['id_role' => 'ROLE-HRD', 'nama_role' => 'HRD']);

        $dirutDivision = Divisi::create([
            'id_divisi' => 'DIV-DIRUT',
            'kode_divisi' => 'DIRUT',
            'nama_divisi' => 'Direktur Utama',
            'tipe' => Divisi::TIPE_DIREKTUR,
            'status_aktif' => 'Aktif',
        ]);
        $diropDivision = Divisi::create([
            'id_divisi' => 'DIV-DIROP',
            'kode_divisi' => 'DIROP',
            'nama_divisi' => 'Direktur Operasional',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $dirutDivision->id_divisi,
            'posisi_bagan' => Divisi::POSISI_DIROPS_PENDUKUNG,
            'status_aktif' => 'Aktif',
        ]);

        Karyawan::create([
            'id_karyawan' => 'EMP-DIRUT',
            'nama' => 'Meida',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Direktur Utama',
            'divisi_id_divisi' => $dirutDivision->id_divisi,
        ]);
        Karyawan::create([
            'id_karyawan' => 'EMP-DIROP',
            'nama' => 'Jeffry',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Direktur Operasional',
            'divisi_id_divisi' => $diropDivision->id_divisi,
            'foto' => 'karyawan/jeffry.jpg',
        ]);
        Karyawan::create([
            'id_karyawan' => 'EMP-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'HRD Manager',
            'divisi_id_divisi' => $dirutDivision->id_divisi,
        ]);
        $hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrd',
            'password' => Hash::make('password'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'EMP-HRD',
        ]);

        $response = $this->actingAs($hrd)->get('/hrd/strukturOrganisasi')->assertOk();
        $content = $response->getContent();

        $this->assertSame(1, substr_count($content, 'data-node-key="kar_EMP-DIROP"'));
        $this->assertStringNotContainsString('data-dept="Direktur Operasional"', $content);
        $this->assertStringContainsString('karyawan/jeffry.jpg', $content);
        $this->assertStringContainsString('"divisi_id":"DIV-DIRUT"', $content);
        $this->assertStringContainsString('data-node-key="kar_EMP-DIRUT"', $content);
    }
}
