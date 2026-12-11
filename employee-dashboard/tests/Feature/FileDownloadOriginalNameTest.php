<?php

namespace Tests\Feature;

use App\Actions\SendConversationMessage;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\SubmitTugas;
use App\Models\Tugas;
use App\Models\User2;
use App\Support\FileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileDownloadOriginalNameTest extends TestCase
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

    public function test_message_attachment_downloads_with_original_filename(): void
    {
        Storage::fake('private');

        $sender = $this->createUser('KR001', 'US001', 'RL002', 'kadiv', 'yemima');
        $recipient = $this->createUser('KR002', 'US002', 'RL001', 'staff', 'kevin');

        $file = UploadedFile::fake()->create('Laporan_Bulanan_Q4.pdf', 100, 'application/pdf');
        $message = app(SendConversationMessage::class)->start(
            $sender,
            $recipient,
            'Terlampir laporan Q4',
            'Laporan Q4',
            $file
        );

        $this->assertNotNull($message->file_lampiran);
        $this->assertStringEndsWith('__Laporan_Bulanan_Q4.pdf', $message->file_lampiran);

        $response = $this->actingAs($recipient)
            ->get(FileStorage::url($message->file_lampiran));

        $response->assertOk();
        $this->assertStringContainsString(
            'Laporan_Bulanan_Q4.pdf',
            (string) $response->headers->get('content-disposition')
        );
    }

    public function test_task_submission_downloads_with_original_filename_even_for_legacy_hashed_path(): void
    {
        Storage::fake('private');

        $kadiv = $this->createUser('KR003', 'US003', 'RL002', 'kadiv', 'rohma');
        $staff = $this->createUser('KR004', 'US004', 'RL001', 'staff', 'cindy');

        $tugas = Tugas::create([
            'id_tugas' => 'TGS0001TEST',
            'judul_tugas' => 'Desain Cover',
            'deskripsi' => 'Buat cover buku',
            'tanggal_dibuat' => now()->toDateString(),
            'deadline' => now()->addDays(2),
            'status' => 'Belum Dikerjakan',
            'karyawan_id_karyawan' => $staff->karyawan_id_karyawan,
        ]);

        Storage::disk('private')->put('submissions/RandomHash123456.jpg', 'fake-image');

        $submit = SubmitTugas::create([
            'id_submit_tugas' => 'SMT0001TEST',
            'tugas_id_tugas' => $tugas->id_tugas,
            'tugas_karyawan_id_karyawan' => $staff->karyawan_id_karyawan,
            'file_hasil' => 'submissions/RandomHash123456.jpg',
            'file_hasil_name' => 'Diagram_Alur_Sistem.jpg',
            'link_submit' => '-',
            'catatan_karyawan' => '-',
            'catatan_revisi' => '-',
            'status_review' => 'Menunggu Review',
            'tanggal_submit' => now()->toDateString(),
        ]);

        $response = $this->actingAs($kadiv)
            ->get(FileStorage::url($submit->file_hasil));

        $response->assertOk();
        $this->assertStringContainsString(
            'Diagram_Alur_Sistem.jpg',
            (string) $response->headers->get('content-disposition')
        );
    }
}
