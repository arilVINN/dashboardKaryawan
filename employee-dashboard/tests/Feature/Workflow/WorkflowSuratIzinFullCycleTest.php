<?php

namespace Tests\Feature\Workflow;

use App\Models\SuratIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Simulates the leave-permission (surat izin) approval chain:
 * staff submission -> kadiv signature + approval -> HRD signature + approval
 * -> downloadable PDF. Also covers the early-approval, cross-division and
 * rejection guards.
 */
class WorkflowSuratIzinFullCycleTest extends TestCase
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

    public function test_staff_request_moves_through_kadiv_then_hrd_and_becomes_a_pdf(): void
    {
        $this->submitStaffRequest();

        $surat = SuratIzin::firstOrFail();

        $this->assertSame('Pending', $surat->status);
        $this->assertSame('kadiv', $surat->tahap);
        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->kadiv->id_user,
            'judul_notifikasi' => 'Surat Izin Menunggu Persetujuan',
        ]);

        // HRD must not short-circuit the kadiv stage.
        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $surat))
            ->assertStatus(409);

        // A kadiv cannot approve without an uploaded signature.
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.suratIzin.acc', $surat))
            ->assertStatus(409);

        // A kadiv from another division cannot approve this request.
        $this->actingAs($this->financeKadiv)
            ->post(route('kadiv.suratIzin.acc', $surat))
            ->assertForbidden();

        // Kadiv uploads a signature and approves -> forwarded to HRD.
        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), [
                'tanda_tangan' => UploadedFile::fake()->image('ttd-kadiv.png', 600, 200),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->kadiv)
            ->get(route('kadiv.signature.show'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.suratIzin.acc', $surat))
            ->assertRedirect()
            ->assertSessionHas('success');

        $surat->refresh();
        $this->assertSame('Pending', $surat->status);
        $this->assertSame('hrd', $surat->tahap);
        $this->assertSame($this->kadiv->karyawan_id_karyawan, $surat->kadiv_id_karyawan);
        Storage::disk('private')->assertExists($surat->kadiv_signature_path);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->hrd->id_user,
            'judul_notifikasi' => 'Surat Izin Menunggu Persetujuan HRD',
        ]);

        // The HRD inbox now lists the request.
        $this->actingAs($this->hrd)
            ->get(route('hrd.suratIzin'))
            ->assertOk()
            ->assertSee($surat->judul_surat);

        $this->actingAs($this->hrd)
            ->post(route('hrd.signature.upload'), [
                'tanda_tangan' => UploadedFile::fake()->image('ttd-hrd.png', 600, 200),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $surat))
            ->assertRedirect()
            ->assertSessionHas('success');

        $surat->refresh();
        $this->assertSame('Disetujui', $surat->status);
        $this->assertSame('selesai', $surat->tahap);
        $this->assertSame($this->hrd->id_user, $surat->hrd_id_user);
        Storage::disk('private')->assertExists($surat->hrd_signature_path);

        // The requester can download the signed PDF once approved.
        $this->actingAs($this->staff)
            ->get(route('suratIzin.pdf', $surat))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_kadiv_can_reject_a_request_and_the_requester_is_notified(): void
    {
        $this->submitStaffRequest();

        $surat = SuratIzin::firstOrFail();

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.suratIzin.tolak', $surat))
            ->assertRedirect()
            ->assertSessionHas('success');

        $surat->refresh();
        $this->assertSame('Ditolak', $surat->status);
        $this->assertSame('selesai', $surat->tahap);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->staff->id_user,
            'judul_notifikasi' => 'Surat Izin Ditolak',
        ]);

        // A rejected request cannot be approved later.
        $this->actingAs($this->hrd)
            ->post(route('hrd.suratIzin.acc', $surat))
            ->assertStatus(409);
    }

    public function test_pdf_is_not_available_before_hrd_approval(): void
    {
        $this->submitStaffRequest();

        $surat = SuratIzin::firstOrFail();

        $this->actingAs($this->staff)
            ->get(route('suratIzin.pdf', $surat))
            ->assertForbidden();
    }

    private function submitStaffRequest(): void
    {
        $this->actingAs($this->staff)
            ->post(route('staff.suratIzin.store'), [
                'tanggal_pengajuan' => now()->toDateString(),
                'keperluan' => 'Pribadi',
                'jenis_pengajuan' => 'Sakit',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->toDateString(),
                'keterangan' => 'Demam',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
