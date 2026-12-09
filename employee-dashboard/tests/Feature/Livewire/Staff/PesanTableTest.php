<?php

namespace Tests\Feature\Livewire\Staff;

use App\Livewire\Staff\PesanTable;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Pesan;
use App\Models\Role;
use App\Models\SuratIzin;
use App\Models\Tugas;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PesanTableTest extends TestCase
{
    use RefreshDatabase;

    private User2 $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'Staff'],
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'Kadiv'],
            ['id_role' => 'ROLE-HRD', 'nama_role' => 'HRD'],
        ]);
        Divisi::create(['id_divisi' => 'DIV-IT', 'kode_divisi' => 'IT', 'nama_divisi' => 'Teknologi Informasi', 'status_aktif' => 'Aktif']);

        $this->staff = $this->account('KRY-S', 'Staff Satu', 'ROLE-STAFF', 'staffsatu');
        $sender = $this->account('KRY-A', 'Abby Sender', 'ROLE-KADIV', 'abby');
        $this->account('KRY-H', 'Hrd Satu', 'ROLE-HRD', 'hrdsatu');

        Tugas::create([
            'id_tugas' => 'T-1',
            'karyawan_id_karyawan' => 'KRY-S',
            'judul_tugas' => 'Desain Logo',
            'deskripsi' => 'Desain Logo desc',
            'deadline' => now()->addDays(10)->toDateString(),
            'progress' => '0',
            'status' => Tugas::STATUS_BARU,
            'tanggal_dibuat' => now(),
            'tanggal_update' => now(),
        ]);
        Pesan::create([
            'id_pesan' => 'P-T1',
            'judul_pesan' => 'Versi Revisi',
            'deskripsi' => 'Versi Revisi body',
            'tipe' => 'pesan',
            'tanggal_pesan' => '2026-10-01',
            'tugas_id_tugas' => 'T-1',
            'tugas_karyawan_id_karyawan' => 'KRY-S',
            'pengirim_id_user' => $sender->id_user,
            'penerima_id_user' => $this->staff->id_user,
        ]);
        Pesan::create([
            'id_pesan' => 'P-D1',
            'judul_pesan' => 'Rapat Mingguan',
            'deskripsi' => 'Rapat Mingguan body',
            'tipe' => 'pesan',
            'tanggal_pesan' => '2026-10-02',
            'tugas_id_tugas' => null,
            'tugas_karyawan_id_karyawan' => null,
            'pengirim_id_user' => $sender->id_user,
            'penerima_id_user' => $this->staff->id_user,
        ]);
    }

    private function account(string $id, string $nama, string $role, string $username): User2
    {
        Karyawan::create(['id_karyawan' => $id, 'nama' => $nama, 'jenis_kelamin' => 'Laki-laki', 'jabatan' => $nama, 'divisi_id_divisi' => 'DIV-IT']);

        return User2::create([
            'id_user' => 'USR-'.$id,
            'username' => $username,
            'password' => Hash::make('pass123'),
            'role_id_role' => $role,
            'karyawan_id_karyawan' => $id,
        ]);
    }

    public function test_renders_threads_and_direct_messages(): void
    {
        Livewire::actingAs($this->staff)->test(PesanTable::class)
            ->assertSee('Tugas: Desain Logo')
            ->assertSee('Rapat Mingguan');
    }

    public function test_filters_by_jenis(): void
    {
        Livewire::actingAs($this->staff)->test(PesanTable::class)
            ->set('jenis', 'langsung')
            ->assertSee('Rapat Mingguan')
            ->assertDontSee('Desain Logo');
    }

    public function test_searches_by_judul_or_pengirim(): void
    {
        Livewire::actingAs($this->staff)->test(PesanTable::class)
            ->set('search', 'rapat')
            ->assertSee('Rapat Mingguan')
            ->assertDontSee('Desain Logo');
    }

    public function test_shows_sent_messages_as_outgoing(): void
    {
        $sender = User2::where('username', 'abby')->firstOrFail();

        Pesan::create([
            'id_pesan' => 'P-OUT',
            'judul_pesan' => 'Pesan Keluar',
            'deskripsi' => 'Pesan Keluar body',
            'tipe' => 'pesan',
            'tanggal_pesan' => '2026-10-03',
            'tugas_id_tugas' => null,
            'tugas_karyawan_id_karyawan' => null,
            'pengirim_id_user' => $this->staff->id_user,
            'penerima_id_user' => $sender->id_user,
        ]);

        Livewire::actingAs($this->staff)->test(PesanTable::class)
            ->assertSee('Pesan Keluar')
            ->assertSee('Anda')
            ->assertSee('Ke: Abby Sender');
    }

    public function test_staff_can_submit_surat_izin_from_the_page_form(): void
    {
        $response = $this->actingAs($this->staff)->post(route('staff.suratIzin.store'), [
            'judul_surat' => 'Izin Sakit',
            'tanggal_izin' => '2026-10-20',
            'keterangan' => 'Sedang sakit',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Surat izin berhasil dikirim.');
        $this->assertDatabaseHas('surat_izin', [
            'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
            'judul_surat' => 'Izin Sakit',
            'keterangan' => 'Sedang sakit',
        ]);
        $this->assertSame(6, strlen(SuratIzin::query()->value('id_surat')));
    }

    public function test_staff_can_submit_the_new_perizinan_form(): void
    {
        $response = $this->actingAs($this->staff)->post(route('staff.suratIzin.store'), [
            'tanggal_pengajuan' => now()->toDateString(),
            'keperluan' => 'Dinas',
            'jenis_pengajuan' => 'Kunjungan Klien atau Lapangan',
            'tanggal_mulai' => '2026-11-27',
            'tanggal_selesai' => '2026-11-28',
            'keterangan' => 'Kunjungan klien baru',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Surat izin berhasil dikirim.');

        $this->assertDatabaseHas('surat_izin', [
            'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
            'keperluan' => 'Dinas',
            'kategori_pengajuan' => 'Dinas Luar',
            'jenis_izin' => 'Kunjungan Klien atau Lapangan',
            'judul_surat' => 'Pengajuan Dinas Luar - Kunjungan Klien atau Lapangan',
            'tanggal_mulai' => '2026-11-27 00:00:00',
            'tanggal_selesai' => '2026-11-28 00:00:00',
        ]);
    }

    public function test_surat_izin_modal_is_rendered_once_on_staff_surat_izin_page(): void
    {
        $response = $this->actingAs($this->staff)->get('/staff/suratIzin');

        $response->assertOk()
            ->assertSee('name="tanggal_pengajuan"', false)
            ->assertSee('name="keperluan"', false)
            ->assertSee('name="jenis_pengajuan"', false)
            ->assertSee('name="jam_pengajuan"', false)
            ->assertSee('placeholder="HH:MM"', false)
            ->assertSee('Izin')
            ->assertSee('Telat')
            ->assertSee('Alpha')
            ->assertSee('Sakit')
            ->assertSee('Tidak Masuk')
            ->assertSee('Lainnya')
            ->assertSee('Ajukan Perizinan')
            ->assertSee('Status Surat Izin Saya');
        $this->assertSame(1, substr_count($response->getContent(), 'id="modalSuratIzin"'));

        $this->actingAs($this->staff)
            ->get('/pesan')
            ->assertOk()
            ->assertDontSee('id="modalSuratIzin"', false)
            ->assertDontSee('Status Surat Izin Saya');
    }

    public function test_non_staff_cannot_submit_surat_izin(): void
    {
        $hrd = User2::where('username', 'hrdsatu')->firstOrFail();

        $this->actingAs($hrd)
            ->post(route('staff.suratIzin.store'), [
                'judul_surat' => 'Izin Sakit',
                'tanggal_izin' => '2026-10-20',
            ])
            ->assertRedirect(route('hrd.dashboard'))
            ->assertSessionHas('forbidden');

        $this->assertDatabaseCount('surat_izin', 0);
    }

    public function test_non_staff_is_forbidden(): void
    {
        $hrd = User2::where('username', 'hrdsatu')->first();

        Livewire::actingAs($hrd)->test(PesanTable::class)->assertForbidden();
    }
}
