<?php

namespace Tests\Feature\Workflow;

use App\Models\SubmitTugas;
use App\Models\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Simulates the kadiv -> staff -> kadiv task lifecycle across the web and API
 * surfaces: assignment, submission, revision request, resubmission, ACC.
 */
class WorkflowTugasFullCycleTest extends TestCase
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

    public function test_tugas_survives_the_full_assign_submit_revise_accept_cycle(): void
    {
        $create = $this->actingAs($this->kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
                'judul_tugas' => 'Implementasi Workflow Test',
                'deskripsi' => 'Pastikan alur tugas berjalan dari awal sampai ACC.',
                'deadline' => now()->addDays(7)->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        $id = $create->json('data.id_tugas');
        $this->assertNotEmpty($id);

        $this->assertDatabaseHas('tugas', [
            'id_tugas' => $id,
            'karyawan_id_karyawan' => $this->staff->karyawan_id_karyawan,
            'status' => Tugas::STATUS_BARU,
        ]);

        // The assignee is notified and can see the task on both surfaces.
        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->staff->id_user,
            'judul_notifikasi' => 'Tugas Baru',
            'tugas_id_tugas' => $id,
        ]);

        $this->actingAs($this->staff)
            ->get(route('tugas'))
            ->assertOk()
            ->assertSee('Daftar Tugas');

        $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/staff/tugas')
            ->assertOk()
            ->assertJsonFragment(['id_tugas' => $id]);

        // 1. Staff submits at 100% -> waiting for kadiv approval.
        $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/tugas/{$id}/submit", [
                'catatan_karyawan' => 'Dokumen awal selesai.',
                'progress' => 100,
            ])
            ->assertOk();

        $this->assertDatabaseHas('tugas', [
            'id_tugas' => $id,
            'status' => Tugas::STATUS_MENUNGGU_ACC,
            'progress' => '100',
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->kadiv->id_user,
            'judul_notifikasi' => 'Pengumpulan Tugas',
            'tugas_id_tugas' => $id,
        ]);

        // 2. Kadiv asks for a revision with a new deadline.
        $revisionDeadline = now()->addDays(3)->format('Y-m-d\TH:i');

        $this->actingAs($this->kadiv, 'sanctum')
            ->postJson("/api/kadiv/tugas/{$id}/review", [
                'status_review' => 'revisi',
                'catatan_revisi' => 'Tambahkan lampiran dokumentasi.',
                'deadline' => $revisionDeadline,
            ])
            ->assertOk();

        $this->assertDatabaseHas('tugas', [
            'id_tugas' => $id,
            'status' => Tugas::STATUS_BERJALAN,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->staff->id_user,
            'judul_notifikasi' => 'Revisi Tugas',
            'tugas_id_tugas' => $id,
        ]);

        // 3. Staff resubmits after the revision.
        $this->travel(1)->seconds();

        $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/tugas/{$id}/submit", [
                'catatan_karyawan' => 'Dokumentasi sudah dilampirkan.',
                'progress' => 100,
            ])
            ->assertOk();

        $this->assertDatabaseHas('tugas', [
            'id_tugas' => $id,
            'status' => Tugas::STATUS_MENUNGGU_ACC,
        ]);

        // 4. Kadiv accepts; a second ACC is rejected by the guard.
        $this->actingAs($this->kadiv, 'sanctum')
            ->postJson("/api/kadiv/tugas/{$id}/review", [
                'status_review' => 'acc',
            ])
            ->assertOk();

        $this->assertDatabaseHas('tugas', [
            'id_tugas' => $id,
            'status' => Tugas::STATUS_SUDAH_ACC,
        ]);

        $this->actingAs($this->kadiv, 'sanctum')
            ->postJson("/api/kadiv/tugas/{$id}/review", [
                'status_review' => 'acc',
            ])
            ->assertForbidden();

        // History is preserved: two submissions, one accepted and one revised.
        $this->assertSame(
            2,
            SubmitTugas::where('tugas_id_tugas', $id)->count()
        );
    }

    public function test_staff_cannot_submit_a_task_belonging_to_another_employee(): void
    {
        $other = $this->makeWorkflowActor(
            'OTH',
            'staff.other',
            'ROLE-STAFF',
            'DIV-IT',
            'Staff Lain',
            'Staff IT',
        );

        $create = $this->actingAs($this->kadiv, 'sanctum')
            ->postJson('/api/kadiv/tugas', [
                'karyawan_id_karyawan' => $other->karyawan_id_karyawan,
                'judul_tugas' => 'Tugas Milik Orang Lain',
                'deskripsi' => 'Hanya pemilik tugas yang boleh submit.',
                'deadline' => now()->addDays(3)->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        $id = $create->json('data.id_tugas');

        $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/tugas/{$id}/submit", [
                'catatan_karyawan' => 'Mencoba mengambil tugas orang lain.',
                'progress' => 100,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('submit_tugas', 0);
    }
}
