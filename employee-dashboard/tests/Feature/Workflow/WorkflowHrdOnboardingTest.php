<?php

namespace Tests\Feature\Workflow;

use App\Models\Karyawan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Simulates HRD onboarding: create a division, create an employee + login
 * account, grant an additional role, upload a photo, then deactivate the
 * account and prove the login is blocked.
 */
class WorkflowHrdOnboardingTest extends TestCase
{
    use RefreshDatabase;
    use WorkflowSetup;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->setUpWorkflowActors();
    }

    public function test_hrd_onboards_an_employee_and_then_marks_them_out(): void
    {
        // 1. HRD creates the new division.
        $divisiResponse = $this->actingAs($this->hrd)
            ->postJson('/hrd/divisi', [
                'kode_divisi' => 'QA',
                'nama_divisi' => 'Quality Assurance',
                'status_aktif' => 'Aktif',
            ])
            ->assertCreated();

        $divisiId = $divisiResponse->json('data.id_divisi');
        $this->assertNotEmpty($divisiId);
        $this->assertDatabaseHas('divisis', [
            'id_divisi' => $divisiId,
            'kode_divisi' => 'QA',
            'nama_divisi' => 'Quality Assurance',
        ]);

        // 2. HRD creates the employee and its login account in one request.
        $staffResponse = $this->actingAs($this->hrd)
            ->postJson('/hrd/staff', [
                'nama' => 'Karyawan Baru',
                'jenis_kelamin' => 'Perempuan',
                'tanggal_lahir' => '1998-03-10',
                'tanggal_masuk' => now()->toDateString(),
                'no_telepon' => '081298765432',
                'email' => 'karyawan.baru@example.test',
                'divisi_id_divisi' => $divisiId,
                'jabatan' => 'QA Engineer',
                'status_aktif' => 'Aktif',
                'username' => 'karyawan.baru',
                'password' => 'rahasia123',
            ])
            ->assertCreated();

        $karyawanId = $staffResponse->json('data.karyawan.id_karyawan');
        $userId = $staffResponse->json('data.user.id_user');

        $this->assertDatabaseHas('karyawans', [
            'id_karyawan' => $karyawanId,
            'nama' => 'Karyawan Baru',
            'divisi_id_divisi' => $divisiId,
            'jabatan' => 'QA Engineer',
            'status_aktif' => 'Aktif',
        ]);
        $this->assertDatabaseHas('users2', [
            'id_user' => $userId,
            'username' => 'karyawan.baru',
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => $karyawanId,
        ]);
        $this->assertDatabaseHas('jabatan', [
            'division_id' => $divisiId,
            'nama' => 'QA Engineer',
        ]);

        // 3. The new account can authenticate against the API.
        $login = $this->postJson('/api/login', [
            'username' => 'karyawan.baru',
            'password' => 'rahasia123',
        ])->assertOk();

        $this->assertNotEmpty($login->json('access_token'));
        $this->assertSame('staff', $login->json('role'));

        // The API login above logs the new employee into the shared test
        // session; reset it so the HRD/director requests below start clean.
        $this->flushSession();

        // 4. Only a director may grant an extra role; HRD is forbidden.
        $this->actingAs($this->hrd)
            ->put(route('hrd.karyawan.peran', $karyawanId), [
                'roles' => ['ROLE-HRD'],
            ])
            ->assertForbidden();

        $this->actingAs($this->direktur)
            ->put(route('hrd.karyawan.peran', $karyawanId), [
                'roles' => ['ROLE-HRD'],
            ])
            ->assertRedirect(route('hrd.detailKaryawan', $karyawanId))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('role_user', [
            'id_user' => $userId,
            'id_role' => 'ROLE-HRD',
        ]);

        // 5. HRD uploads the profile photo.
        $this->actingAs($this->hrd)
            ->post("/hrd/staff/{$karyawanId}/foto", [
                'foto' => UploadedFile::fake()->image('karyawan-baru.png', 400, 400),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Foto karyawan berhasil diperbarui.');

        $karyawan = Karyawan::findOrFail($karyawanId);
        $this->assertNotNull($karyawan->foto);
        Storage::disk('public')->assertExists($karyawan->foto);

        // 6. HRD marks the employee as departed.
        $tanggalKeluar = now()->subDay()->toDateString();

        $this->actingAs($this->hrd)
            ->patch(route('hrd.karyawan.keluar', $karyawanId), [
                'tanggal_keluar' => $tanggalKeluar,
            ])
            ->assertRedirect(route('hrd.detailKaryawan', $karyawanId))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('karyawans', [
            'id_karyawan' => $karyawanId,
            'tanggal_keluar' => $tanggalKeluar,
            'status_aktif' => 'Tidak Aktif',
            'aktif' => false,
        ]);

        // Account still exists, but login is now blocked.
        $this->assertDatabaseHas('users2', ['id_user' => $userId]);

        $this->postJson('/api/login', [
            'username' => 'karyawan.baru',
            'password' => 'rahasia123',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda dinonaktifkan. Hubungi HRD untuk informasi lebih lanjut.');

        // The turnover page keeps the historical record visible.
        $this->actingAs($this->hrd)
            ->get(route('hrd.turnoverKaryawan'))
            ->assertOk()
            ->assertSee('Karyawan Baru');
    }
}
