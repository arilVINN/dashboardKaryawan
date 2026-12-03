<?php

namespace Tests\Feature;

use App\Livewire\Hrd\KaryawanForm;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class HrdSoftlockTest extends TestCase
{
    use RefreshDatabase;

    private User2 $hrd;

    private User2 $superadmin;

    private Karyawan $karyawanHrd;

    private Jabatan $jabatanHrd;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'R-HRD', 'nama_role' => 'hrd'],
            ['id_role' => 'R-STAFF', 'nama_role' => 'staff'],
            ['id_role' => 'R-SUPER', 'nama_role' => 'superadmin'],
        ]);

        Divisi::create([
            'id_divisi' => 'DIV-HR',
            'kode_divisi' => 'HR',
            'nama_divisi' => 'HR',
            'tipe' => Divisi::TIPE_DIVISI,
            'status_aktif' => 'Aktif',
        ]);

        $this->jabatanHrd = Jabatan::create([
            'division_id' => 'DIV-HR',
            'nama' => 'HRD Manager',
            'role_id_role' => 'R-HRD',
        ]);

        $this->karyawanHrd = Karyawan::create([
            'id_karyawan' => 'KRY-HRD',
            'nama' => 'HRD Tunggal',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_masuk' => '2020-01-01',
            'jabatan' => 'HRD Manager',
            'jabatan_id' => $this->jabatanHrd->id,
            'divisi_id_divisi' => 'DIV-HR',
            'status_aktif' => 'Aktif',
            'aktif' => true,
        ]);

        $this->hrd = User2::create([
            'id_user' => 'US-HRD',
            'username' => 'hrdtunggal',
            'password' => Hash::make('rahasia123'),
            'role_id_role' => 'R-HRD',
            'karyawan_id_karyawan' => $this->karyawanHrd->id_karyawan,
        ]);

        Karyawan::create([
            'id_karyawan' => 'KRY-SUPER',
            'nama' => 'Super Admin',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Superadmin',
            'divisi_id_divisi' => 'DIV-HR',
        ]);
        $this->superadmin = User2::create([
            'id_user' => 'US-SUPER',
            'username' => 'superadmin',
            'password' => Hash::make('rahasia123'),
            'role_id_role' => 'R-SUPER',
            'karyawan_id_karyawan' => 'KRY-SUPER',
        ]);
    }

    public function test_hrd_cannot_deactivate_their_own_account_via_edit_form(): void
    {
        $this->hrd->createToken('test');
        $versiAwal = $this->hrd->fresh()->session_version;
        $tokenAwal = $this->hrd->fresh()->tokens()->count();

        Livewire::actingAs($this->hrd)
            ->test(KaryawanForm::class)
            ->call('buka', 'edit', $this->karyawanHrd->id_karyawan)
            ->assertSet('statusTerkunci', true)
            ->set('statusAktif', 'Tidak Aktif')
            ->call('simpan')
            ->assertHasErrors('statusAktif');

        $this->assertSame('Aktif', $this->karyawanHrd->fresh()->status_aktif);
        $this->assertTrue((bool) $this->karyawanHrd->fresh()->aktif);
        $this->assertSame($versiAwal, $this->hrd->fresh()->session_version);
        $this->assertSame($tokenAwal, $this->hrd->fresh()->tokens()->count());
    }

    public function test_last_active_hrd_cannot_be_deactivated_by_another_writer(): void
    {
        $versiAwal = $this->hrd->fresh()->session_version;

        Livewire::actingAs($this->superadmin)
            ->test(KaryawanForm::class)
            ->call('buka', 'edit', $this->karyawanHrd->id_karyawan)
            ->assertSet('statusTerkunci', true)
            ->set('statusAktif', 'Tidak Aktif')
            ->call('simpan')
            ->assertHasErrors('statusAktif');

        $this->assertSame('Aktif', $this->karyawanHrd->fresh()->status_aktif);
        $this->assertSame($versiAwal, $this->hrd->fresh()->session_version);
    }

    public function test_other_employees_can_still_be_deactivated(): void
    {
        $jabatanStaff = Jabatan::create([
            'division_id' => 'DIV-HR',
            'nama' => 'Staff',
            'role_id_role' => 'R-STAFF',
        ]);
        $karyawan = Karyawan::create([
            'id_karyawan' => 'KRY-STAFF',
            'nama' => 'Staff Biasa',
            'jenis_kelamin' => 'Laki-laki',
            'jabatan' => 'Staff',
            'jabatan_id' => $jabatanStaff->id,
            'divisi_id_divisi' => 'DIV-HR',
        ]);
        User2::create([
            'id_user' => 'US-STAFF',
            'username' => 'staffbiasa',
            'password' => Hash::make('rahasia123'),
            'role_id_role' => 'R-STAFF',
            'karyawan_id_karyawan' => 'KRY-STAFF',
        ]);

        Livewire::actingAs($this->hrd)
            ->test(KaryawanForm::class)
            ->call('buka', 'edit', $karyawan->id_karyawan)
            ->assertSet('statusTerkunci', false)
            ->set('statusAktif', 'Tidak Aktif')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Tidak Aktif', $karyawan->fresh()->status_aktif);
    }

    public function test_legacy_api_deactivation_is_blocked_with_a_clear_message(): void
    {
        $this->actingAs($this->hrd)
            ->postJson('/api/hrd/staff/'.$this->karyawanHrd->id_karyawan, [
                'status_aktif' => 'Tidak Aktif',
                '_method' => 'PUT',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_aktif');

        $this->assertSame('Aktif', $this->karyawanHrd->fresh()->status_aktif);
    }
}
