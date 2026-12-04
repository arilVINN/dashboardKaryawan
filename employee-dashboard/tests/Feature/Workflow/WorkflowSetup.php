<?php

namespace Tests\Feature\Workflow;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Support\Facades\Hash;

/**
 * Shared actors for the end-to-end workflow simulations.
 *
 * The suite deliberately avoids DatabaseSeeder so every scenario starts from
 * a small, explicit company: one operational division (IT), Finance and HR.
 */
trait WorkflowSetup
{
    protected User2 $staff;

    protected User2 $kadiv;

    protected User2 $financeKadiv;

    protected User2 $hrd;

    protected User2 $direktur;

    protected function setUpWorkflowActors(): void
    {
        Role::insert([
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'staff'],
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'kadiv'],
            ['id_role' => 'ROLE-HRD', 'nama_role' => 'hrd'],
            ['id_role' => 'ROLE-DIREKTUR', 'nama_role' => 'direktur'],
        ]);

        Divisi::create([
            'id_divisi' => 'DIV-IT',
            'kode_divisi' => 'IT',
            'nama_divisi' => 'Teknologi Informasi',
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-FIN',
            'kode_divisi' => 'FIN',
            'nama_divisi' => 'Finance & Accounting',
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DIV-HR',
            'kode_divisi' => 'HR',
            'nama_divisi' => 'Human Resources',
            'status_aktif' => 'Aktif',
        ]);

        $this->staff = $this->makeWorkflowActor('STF', 'staff.one', 'ROLE-STAFF', 'DIV-IT', 'Staff Satu', 'Staff IT');
        $this->kadiv = $this->makeWorkflowActor('KAD', 'kadiv.it', 'ROLE-KADIV', 'DIV-IT', 'Kadiv IT', 'Kepala Divisi IT');
        $this->financeKadiv = $this->makeWorkflowActor('FIN', 'kadiv.fin', 'ROLE-KADIV', 'DIV-FIN', 'Kadiv Finance', 'Kepala Divisi Finance');
        $this->hrd = $this->makeWorkflowActor('HRD', 'hrd.one', 'ROLE-HRD', 'DIV-HR', 'HRD Satu', 'HRD Manager');
        $this->direktur = $this->makeWorkflowActor('DIR', 'direktur.one', 'ROLE-DIREKTUR', 'DIV-IT', 'Direktur Satu', 'Direktur Utama');
    }

    protected function makeWorkflowActor(
        string $prefix,
        string $username,
        string $roleId,
        string $divisiId,
        string $nama,
        string $jabatan = 'Staff',
    ): User2 {
        $karyawan = Karyawan::create([
            'id_karyawan' => 'KRY-'.$prefix,
            'nama' => $nama,
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1990-01-01',
            'tanggal_masuk' => '2025-01-01',
            'no_telepon' => '081234567890',
            'email' => strtolower($prefix).'@example.test',
            'jabatan' => $jabatan,
            'divisi_id_divisi' => $divisiId,
            'status_aktif' => 'Aktif',
            'aktif' => true,
        ]);

        return User2::create([
            'id_user' => 'USR-'.$prefix,
            'username' => $username,
            'password' => Hash::make('pass123'),
            'role_id_role' => $roleId,
            'karyawan_id_karyawan' => $karyawan->id_karyawan,
        ]);
    }
}
