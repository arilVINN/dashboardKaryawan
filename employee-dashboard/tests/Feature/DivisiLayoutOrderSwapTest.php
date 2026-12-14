<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DivisiLayoutOrderSwapTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_division_order_swaps_with_the_division_at_that_position(): void
    {
        Role::create(['id_role' => 'ROLE-HRD', 'nama_role' => 'hrd']);

        $director = Divisi::create([
            'id_divisi' => 'DIV-DIR',
            'kode_divisi' => 'DIRUT',
            'nama_divisi' => 'Direktur Utama',
            'tipe' => Divisi::TIPE_DIREKTUR,
            'status_aktif' => 'Aktif',
        ]);
        $management = Divisi::create([
            'id_divisi' => 'DIV-MGT',
            'kode_divisi' => 'MGT',
            'nama_divisi' => 'Manajemen',
            'tipe' => Divisi::TIPE_MANAJEMEN,
            'parent_id' => $director->id_divisi,
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-KJ',
            'kode_divisi' => 'KJ',
            'nama_divisi' => 'Kelas Kerjasama',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $management->id_divisi,
            'posisi_bagan' => Divisi::POSISI_OPERASIONAL,
            'urutan' => 1,
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-AE',
            'kode_divisi' => 'AE',
            'nama_divisi' => 'Academic Event',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $management->id_divisi,
            'posisi_bagan' => Divisi::POSISI_OPERASIONAL,
            'urutan' => 6,
            'status_aktif' => 'Aktif',
        ]);

        Karyawan::create([
            'id_karyawan' => 'EMP-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'HRD Manager',
            'divisi_id_divisi' => $management->id_divisi,
        ]);
        $hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrd',
            'password' => Hash::make('password'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'EMP-HRD',
        ]);

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->actingAs($hrd)
            ->postJson(route('strukturOrganisasi.divisiLayout'), [
                'id_divisi' => 'DIV-KJ',
                'target' => '__operasional__',
                'placement' => 'below',
                'urutan' => 6,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(6, Divisi::whereKey('DIV-KJ')->value('urutan'));
        $this->assertSame(1, Divisi::whereKey('DIV-AE')->value('urutan'));
    }

    public function test_existing_duplicate_main_row_orders_are_normalized_after_an_order_update(): void
    {
        Role::create(['id_role' => 'ROLE-HRD', 'nama_role' => 'hrd']);

        $director = Divisi::create([
            'id_divisi' => 'DIV-DIR',
            'kode_divisi' => 'DIRUT',
            'nama_divisi' => 'Direktur Utama',
            'tipe' => Divisi::TIPE_DIREKTUR,
            'status_aktif' => 'Aktif',
        ]);
        $management = Divisi::create([
            'id_divisi' => 'DIV-MGT',
            'kode_divisi' => 'MGT',
            'nama_divisi' => 'Manajemen',
            'tipe' => Divisi::TIPE_MANAJEMEN,
            'parent_id' => $director->id_divisi,
            'status_aktif' => 'Aktif',
        ]);
        $mainDivisions = [
            ['DIV-A', Divisi::POSISI_OPERASIONAL],
            ['DIV-B', Divisi::POSISI_OPERASIONAL],
            ['DIV-LEFT-A', Divisi::POSISI_DIRUT_PENDUKUNG],
            ['DIV-LEFT-B', Divisi::POSISI_DIRUT_PENDUKUNG],
            ['DIV-RIGHT-A', Divisi::POSISI_DIROPS_PENDUKUNG],
            ['DIV-RIGHT-B', Divisi::POSISI_DIROPS_PENDUKUNG],
        ];
        foreach ($mainDivisions as [$id, $position]) {
            Divisi::create([
                'id_divisi' => $id,
                'kode_divisi' => $id,
                'nama_divisi' => $id,
                'tipe' => Divisi::TIPE_DIVISI,
                'parent_id' => $management->id_divisi,
                'posisi_bagan' => $position,
                'urutan' => 1,
                'status_aktif' => 'Aktif',
            ]);
        }

        Karyawan::create([
            'id_karyawan' => 'EMP-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'HRD Manager',
            'divisi_id_divisi' => $management->id_divisi,
        ]);
        $hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrd',
            'password' => Hash::make('password'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'EMP-HRD',
        ]);

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->actingAs($hrd)
            ->postJson(route('strukturOrganisasi.divisiLayout'), [
                'id_divisi' => 'DIV-A',
                'target' => '__operasional__',
                'urutan' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        foreach ([
            Divisi::POSISI_OPERASIONAL => ['DIV-A', 'DIV-B'],
            Divisi::POSISI_DIRUT_PENDUKUNG => ['DIV-LEFT-A', 'DIV-LEFT-B'],
            Divisi::POSISI_DIROPS_PENDUKUNG => ['DIV-RIGHT-A', 'DIV-RIGHT-B'],
        ] as $position => $divisionIds) {
            $orders = Divisi::whereIn('id_divisi', $divisionIds)
                ->orderBy('urutan')
                ->pluck('urutan')
                ->all();

            $this->assertSame([1, 2], $orders, "Orders should be unique within the {$position} area.");
        }
    }

    public function test_changing_nested_division_order_does_not_swap_with_a_sibling(): void
    {
        Role::create(['id_role' => 'ROLE-HRD', 'nama_role' => 'hrd']);

        $management = Divisi::create([
            'id_divisi' => 'DIV-MGT',
            'kode_divisi' => 'MGT',
            'nama_divisi' => 'Manajemen',
            'tipe' => Divisi::TIPE_MANAJEMEN,
            'status_aktif' => 'Aktif',
        ]);
        $parentDivision = Divisi::create([
            'id_divisi' => 'DIV-PARENT',
            'kode_divisi' => 'PARENT',
            'nama_divisi' => 'Divisi Induk',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $management->id_divisi,
            'posisi_bagan' => Divisi::POSISI_OPERASIONAL,
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-CHILD',
            'kode_divisi' => 'CHILD',
            'nama_divisi' => 'Divisi Turunan',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $parentDivision->id_divisi,
            'posisi_bagan' => Divisi::POSISI_OPERASIONAL,
            'urutan' => 1,
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-SIBLING',
            'kode_divisi' => 'SIBLING',
            'nama_divisi' => 'Turunan Sebaris',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $parentDivision->id_divisi,
            'posisi_bagan' => Divisi::POSISI_OPERASIONAL,
            'urutan' => 6,
            'status_aktif' => 'Aktif',
        ]);

        Karyawan::create([
            'id_karyawan' => 'EMP-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'HRD Manager',
            'divisi_id_divisi' => $management->id_divisi,
        ]);
        $hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrd',
            'password' => Hash::make('password'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'EMP-HRD',
        ]);

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->actingAs($hrd)
            ->postJson(route('strukturOrganisasi.divisiLayout'), [
                'id_divisi' => 'DIV-CHILD',
                'target' => 'DIV-PARENT',
                'placement' => 'below',
                'urutan' => 6,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(6, Divisi::whereKey('DIV-CHILD')->value('urutan'));
        $this->assertSame(6, Divisi::whereKey('DIV-SIBLING')->value('urutan'));
    }

    public function test_moving_finance_to_the_director_of_operations_side_swaps_main_row_occupant(): void
    {
        Role::create(['id_role' => 'ROLE-HRD', 'nama_role' => 'hrd']);

        $director = Divisi::create([
            'id_divisi' => 'DIV-DIR',
            'kode_divisi' => 'DIRUT',
            'nama_divisi' => 'Direktur Utama',
            'tipe' => Divisi::TIPE_DIREKTUR,
            'status_aktif' => 'Aktif',
        ]);
        $management = Divisi::create([
            'id_divisi' => 'DIV-MGT',
            'kode_divisi' => 'MGT',
            'nama_divisi' => 'Manajemen',
            'tipe' => Divisi::TIPE_MANAJEMEN,
            'parent_id' => $director->id_divisi,
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-FIN',
            'kode_divisi' => 'FIN',
            'nama_divisi' => 'Finance',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $management->id_divisi,
            'posisi_bagan' => Divisi::POSISI_OPERASIONAL,
            'urutan' => 4,
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-HR',
            'kode_divisi' => 'HR',
            'nama_divisi' => 'HR',
            'tipe' => Divisi::TIPE_DIVISI,
            'parent_id' => $management->id_divisi,
            'posisi_bagan' => Divisi::POSISI_DIROPS_PENDUKUNG,
            'urutan' => 4,
            'status_aktif' => 'Aktif',
        ]);

        Karyawan::create([
            'id_karyawan' => 'EMP-HRD',
            'nama' => 'HRD User',
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'HRD Manager',
            'divisi_id_divisi' => $management->id_divisi,
        ]);
        $hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrd',
            'password' => Hash::make('password'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'EMP-HRD',
        ]);

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->actingAs($hrd)
            ->postJson(route('strukturOrganisasi.divisiLayout'), [
                'id_divisi' => 'DIV-FIN',
                'target' => '__dirops__',
                'urutan' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(Divisi::POSISI_DIROPS_PENDUKUNG, Divisi::whereKey('DIV-FIN')->value('posisi_bagan'));
        $this->assertSame(Divisi::POSISI_OPERASIONAL, Divisi::whereKey('DIV-HR')->value('posisi_bagan'));
    }
}
