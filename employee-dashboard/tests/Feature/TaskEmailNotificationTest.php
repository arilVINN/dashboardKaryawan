<?php

namespace Tests\Feature;

use App\Livewire\Kadiv\TugasTable;
use App\Mail\TugasMail;
use App\Models\Tugas;
use App\Models\User2;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TaskEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_creating_a_task_sends_an_email_to_the_assigned_employee(): void
    {
        Mail::fake();

        $kadiv = User2::where('username', 'rohma')->firstOrFail();
        $staff = User2::where('username', 'cindy')->firstOrFail()->karyawan;

        $this->actingAs($kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $staff->id_karyawan,
                'judul_tugas' => 'Tugas Email',
                'deskripsi' => 'Mohon dikerjakan sebelum tenggat.',
                'deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        Mail::assertSent(
            TugasMail::class,
            fn (TugasMail $mail) => $mail->hasTo($staff->email)
        );
    }

    public function test_email_is_queued_when_queue_notifications_are_enabled(): void
    {
        config(['mail.queue_notifications' => true]);
        Mail::fake();

        $kadiv = User2::where('username', 'rohma')->firstOrFail();
        $staff = User2::where('username', 'cindy')->firstOrFail()->karyawan;

        $this->actingAs($kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $staff->id_karyawan,
                'judul_tugas' => 'Tugas Queue',
                'deskripsi' => 'Harus masuk queue.',
                'deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        Mail::assertQueued(
            TugasMail::class,
            fn (TugasMail $mail) => $mail->hasTo($staff->email)
        );
    }

    public function test_the_database_notification_is_still_created(): void
    {
        Mail::fake();

        $kadiv = User2::where('username', 'rohma')->firstOrFail();
        $staff = User2::where('username', 'cindy')->firstOrFail()->karyawan;
        $staffUser = User2::where('karyawan_id_karyawan', $staff->id_karyawan)->firstOrFail();

        $this->actingAs($kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $staff->id_karyawan,
                'judul_tugas' => 'Tugas Notifikasi',
                'deskripsi' => 'Cek notifikasi.',
                'deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $staffUser->id_user,
            'judul_notifikasi' => 'Tugas Baru',
            'isi_notif' => 'Tugas Notifikasi',
        ]);
    }

    public function test_no_email_is_sent_when_the_employee_has_no_address(): void
    {
        Mail::fake();

        $staff = User2::where('username', 'cindy')->firstOrFail()->karyawan;
        $staff->update(['email' => null]);

        $kadiv = User2::where('username', 'rohma')->firstOrFail();

        $this->actingAs($kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $staff->id_karyawan,
                'judul_tugas' => 'Tanpa Email',
                'deskripsi' => 'Karyawan ini tidak punya email.',
                'deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        Mail::assertNothingOutgoing();
    }

    public function test_livewire_task_creation_uses_the_safe_id_generator_and_sends_email(): void
    {
        Mail::fake();

        $kadiv = User2::where('username', 'rohma')->firstOrFail();
        $staff = User2::where('username', 'cindy')->firstOrFail()->karyawan;

        Livewire::actingAs($kadiv)
            ->test(TugasTable::class)
            ->set('judul', 'Tugas Livewire')
            ->set('deskripsi', 'Dibuat dari modal.')
            ->set('tenggat', now()->addDay()->format('Y-m-d H:i:s'))
            ->set('recipient', $staff->id_karyawan)
            ->call('createTask')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tugas', [
            'id_tugas' => 'TG001',
            'judul_tugas' => 'Tugas Livewire',
        ]);

        Mail::assertSent(
            TugasMail::class,
            fn (TugasMail $mail) => $mail->hasTo($staff->email)
        );
    }

    public function test_task_creation_works_when_legacy_tgs_ids_exist(): void
    {
        // Legacy rows use opaque "TGS-*" task IDs. The old generator sorted
        // IDs as strings, picked TGS-*, and produced TG001 again, which
        // collided with the existing primary key and returned a 500.
        $staff = User2::where('username', 'cindy')->firstOrFail()->karyawan;

        Tugas::withoutEvents(fn () => Tugas::create([
            'id_tugas' => 'TGS-LEGACY',
            'karyawan_id_karyawan' => $staff->id_karyawan,
            'judul_tugas' => 'Tugas Legacy',
            'deskripsi' => 'ID lama yang tidak boleh merusak generator.',
            'deadline' => now()->addDay(),
            'progress' => '0',
            'status' => Tugas::STATUS_BARU,
            'tanggal_dibuat' => now(),
            'tanggal_update' => now(),
        ]));

        $this->assertGreaterThan(
            0,
            Tugas::where('id_tugas', 'like', 'TGS-%')->count()
        );

        Mail::fake();

        $kadiv = User2::where('username', 'rohma')->firstOrFail();

        $this->actingAs($kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $staff->id_karyawan,
                'judul_tugas' => 'Setelah ID Legacy',
                'deskripsi' => 'Harus tetap bisa dibuat.',
                'deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.id_tugas', 'TG001');

        $this->assertDatabaseHas('tugas', ['id_tugas' => 'TG001']);
    }

    public function test_the_email_renders_the_task_details_and_task_link(): void
    {
        $staff = User2::where('username', 'cindy')->firstOrFail()->karyawan;

        $tugas = Tugas::withoutEvents(fn () => Tugas::create([
            'id_tugas' => 'TG900',
            'karyawan_id_karyawan' => $staff->id_karyawan,
            'judul_tugas' => 'Tugas Render Email',
            'deskripsi' => 'Detail tugas untuk email.',
            'deadline' => now()->addDay(),
            'progress' => '0',
            'status' => Tugas::STATUS_BARU,
            'tanggal_dibuat' => now(),
            'tanggal_update' => now(),
        ]));

        $mail = new TugasMail($tugas);

        $this->assertSame(
            'Notifikasi Tugas Baru: Tugas Render Email',
            $mail->envelope()->subject
        );

        $html = $mail->render();

        $this->assertStringContainsString('Tugas Render Email', $html);
        $this->assertStringContainsString($staff->nama, $html);
        $this->assertStringContainsString(url('/tugas'), $html);
    }
}
