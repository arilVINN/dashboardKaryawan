<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\Role;
use App\Models\SuratPeringatan;
use App\Models\User2;
use App\Services\AttendanceReconciler;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegalAttendanceAccessTest extends TestCase
{
    use RefreshDatabase;

    private User2 $hrd;

    private User2 $legal;

    private User2 $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Role::insert([
            ['id_role' => 'ROLE-HRD', 'nama_role' => 'HRD'],
            ['id_role' => 'ROLE-STAFF', 'nama_role' => 'Staff'],
        ]);

        Divisi::create([
            'id_divisi' => 'DIV-IT',
            'kode_divisi' => 'IT',
            'nama_divisi' => 'Teknologi Informasi',
            'status_aktif' => 'Aktif',
        ]);

        $makeEmployee = function (string $id, string $nama, string $jabatan, bool $aktif = true) {
            return Karyawan::create([
                'id_karyawan' => $id,
                'nama' => $nama,
                'jenis_kelamin' => 'Laki-laki',
                'tanggal_lahir' => '1995-01-01',
                'tanggal_masuk' => '2026-01-01',
                'aktif' => $aktif,
                'no_telepon' => '0812',
                'jabatan' => $jabatan,
                'divisi_id_divisi' => 'DIV-IT',
            ]);
        };

        $makeEmployee('KRY-A', 'Andi Alpha', 'Staff');
        $makeEmployee('KRY-B', 'Budi Alpha', 'Staff');
        $legalEmployee = $makeEmployee('KRY-LGL', 'Kevin Legal', 'Legal');
        $makeEmployee('KRY-HRD', 'HRD User', 'HRD');
        $makeEmployee('KRY-S', 'Staff User', 'Staff');

        $this->legal = User2::create([
            'id_user' => 'USR-LGL',
            'username' => 'legaluser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => $legalEmployee->id_karyawan,
        ]);
        $this->hrd = User2::create([
            'id_user' => 'USR-HRD',
            'username' => 'hrduser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-HRD',
            'karyawan_id_karyawan' => 'KRY-HRD',
        ]);
        $this->staff = User2::create([
            'id_user' => 'USR-S',
            'username' => 'staffuser',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-STAFF',
            'karyawan_id_karyawan' => 'KRY-S',
        ]);
    }

    private function makeForwardedSp(string $karyawanId): SuratPeringatan
    {
        $reconciler = app(AttendanceReconciler::class);
        $reconciler->reconcileRange(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-09'), [$karyawanId]);

        Attendance::query()
            ->where('karyawan_id_karyawan', $karyawanId)
            ->where('status', 'alpha')
            ->update(['is_confirmed' => true, 'confirmed_by' => 'USR-HRD', 'confirmed_at' => now()]);
        $reconciler->detectSpCandidates();

        $sp = SuratPeringatan::where('karyawan_id_karyawan', $karyawanId)->sole();

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.forward', $sp))
            ->assertRedirect();

        return $sp->fresh();
    }

    public function test_is_legal_detects_position_and_excludes_inactive(): void
    {
        $this->assertTrue(Karyawan::find('KRY-LGL')->isLegal());
        $this->assertFalse(Karyawan::find('KRY-A')->isLegal());

        $inactiveLegal = Karyawan::create([
            'id_karyawan' => 'KRY-LGL2',
            'nama' => 'Legal Nonaktif',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'aktif' => false,
            'no_telepon' => '0812',
            'jabatan' => 'Staff Legal',
            'divisi_id_divisi' => 'DIV-IT',
        ]);
        $this->assertFalse($inactiveLegal->isLegal());
    }

    public function test_legal_can_monitor_attendance_read_only(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-07'), ['KRY-A']
        );

        $this->actingAs($this->legal)
            ->get(route('legal.kehadiran', ['from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertSee('Andi Alpha')
            ->assertDontSee('data-modal-open="modalImportFingerprint"', false)
            ->assertDontSee('Konfirmasi Alpha');
    }

    public function test_legal_sidebar_links_render_on_dashboard(): void
    {
        $this->actingAs($this->legal)
            ->get('/')
            ->assertOk()
            ->assertSee('Monitoring Kehadiran')
            ->assertSee('/legal/kehadiran', false)
            // SP queue is reached from the "SP Menunggu" card, not the sidebar.
            ->assertDontSee('Surat Peringatan Legal');

        $this->actingAs($this->staff)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Monitoring Kehadiran');
    }

    public function test_legal_attendance_filters_stay_on_legal_routes(): void
    {
        app(AttendanceReconciler::class)->reconcileRange(
            Carbon::parse('2026-12-07'), Carbon::parse('2026-12-07'), ['KRY-A']
        );

        // Filtering must not bounce the Legal viewer to an HRD route.
        $this->actingAs($this->legal)
            ->get(route('legal.kehadiran', ['from' => '2026-12-07', 'to' => '2026-12-07', 'status' => 'alpha']))
            ->assertOk()
            ->assertSee(route('legal.kehadiran'), false)
            ->assertDontSee(route('hrd.daftarKehadiran'), false)
            ->assertSee('SP Menunggu');

        $this->actingAs($this->legal)
            ->get(route('legal.kehadiran'))
            ->assertOk()
            ->assertSee('action="'.route('legal.kehadiran').'"', false)
            ->assertSee('Monitoring Kehadiran');
    }

    public function test_sp_queue_is_reached_from_card_with_working_breadcrumb(): void
    {
        $this->makeForwardedSp('KRY-A');

        // Card on the attendance page links to the legal SP queue.
        $this->actingAs($this->legal)
            ->get(route('legal.kehadiran'))
            ->assertOk()
            ->assertSee('SP Menunggu')
            ->assertSee(route('legal.suratPeringatan.index'), false);

        // Queue breadcrumb (and back link) return to legal attendance.
        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.index'))
            ->assertOk()
            ->assertSee(route('legal.kehadiran'), false)
            ->assertSee('Kembali ke Monitoring Kehadiran')
            ->assertDontSee(route('hrd.daftarKehadiran'), false);
    }

    public function test_legal_can_open_read_only_recap_matrix(): void
    {
        $this->actingAs($this->legal)
            ->get(route('legal.rekapKehadiran', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Rekap Kehadiran Bulanan')
            ->assertSee('Harian')
            ->assertDontSee('Impor Fingerprint');

        $this->actingAs($this->staff)
            ->get(route('legal.rekapKehadiran'))
            ->assertRedirect();
    }

    public function test_sp_queue_filters_by_status_and_name(): void
    {
        $sp = $this->makeForwardedSp('KRY-A');           // diteruskan_legal, Andi
        $other = $this->makeForwardedSp('KRY-B');        // diteruskan_legal, Budi

        // Filter by status.
        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.index', ['status' => 'diteruskan_legal']))
            ->assertOk()
            ->assertSee('Andi')
            ->assertSee('Budi');

        // Search narrows to one employee.
        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.index', ['q' => 'andi']))
            ->assertOk()
            ->assertSee('Andi')
            ->assertDontSee('Budi');

        // Level renders as a neutral chip, status as a badge label.
        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.index'))
            ->assertOk()
            ->assertSee('SP1')
            ->assertSee('Menunggu Legal')
            ->assertSee('Detail');
    }

    public function test_sp_detail_shows_status_badge_timeline_and_confirm_modal(): void
    {
        $sp = $this->makeForwardedSp('KRY-A');

        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.show', $sp))
            ->assertOk()
            ->assertSee('Menunggu Legal')
            ->assertSee('Diteruskan ke Legal')
            ->assertSee('Diterbitkan')
            ->assertSee('Selesai')
            ->assertSee('alpha terkonfirmasi HRD')
            ->assertSee('modalKonfirmasiKembalikan', false)
            ->assertSee('confirmReturnButton', false)
            ->assertSee('Hanya PDF, maksimal 10 MB');
    }

    public function test_legal_cannot_reach_hrd_attendance_page(): void
    {
        $this->actingAs($this->legal)
            ->get(route('hrd.daftarKehadiran'))
            ->assertRedirect();
    }

    public function test_non_legal_staff_is_denied_legal_pages(): void
    {
        $this->actingAs($this->staff)->get(route('legal.kehadiran'))->assertRedirect();
        $this->actingAs($this->staff)->get(route('legal.suratPeringatan.index'))->assertRedirect();
    }

    public function test_legal_issues_and_completes_forwarded_sp(): void
    {
        $sp = $this->makeForwardedSp('KRY-A');
        $this->assertSame(SuratPeringatan::STATUS_DITERUSKAN_LEGAL, $sp->status);
        $this->assertSame('KRY-LGL', $sp->legal_karyawan_id_karyawan);

        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.index'))
            ->assertOk()
            ->assertSee('Andi Alpha');

        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.show', $sp))
            ->assertOk()
            ->assertSee('Bukti Kehadiran Periode Alpha')
            ->assertSee(Carbon::parse('2026-12-07')->locale('id')->translatedFormat('l, d F Y'));

        Storage::fake('private');
        $pdf = UploadedFile::fake()->createWithContent('sp.pdf', '%PDF-1.4 dummy');
        $this->actingAs($this->legal)
            ->post(route('legal.suratPeringatan.issue', $sp), ['file' => $pdf])
            ->assertRedirect()
            ->assertSessionHas('success');

        $sp->refresh();
        $this->assertSame(SuratPeringatan::STATUS_DITERBITKAN, $sp->status);
        $this->assertNotNull($sp->file);
        $this->assertNotNull($sp->issued_at);
        Storage::disk('private')->assertExists($sp->file);
        $this->assertTrue(
            Notifikasi::where('user_id_user', 'USR-HRD')
                ->where('judul_notifikasi', 'SP diterbitkan Legal')
                ->exists()
        );

        $this->actingAs($this->legal)
            ->post(route('legal.suratPeringatan.complete', $sp))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(SuratPeringatan::STATUS_SELESAI, $sp->fresh()->status);
    }

    public function test_legal_can_return_sp_and_hrd_can_reforward(): void
    {
        $sp = $this->makeForwardedSp('KRY-B');

        $this->actingAs($this->legal)
            ->post(route('legal.suratPeringatan.return', $sp), ['catatan' => 'bukti kurang lengkap'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $sp->refresh();
        $this->assertSame(SuratPeringatan::STATUS_KEMBALI_KE_HRD, $sp->status);
        $this->assertSame('bukti kurang lengkap', $sp->catatan);

        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.index'))
            ->assertOk()
            ->assertSee('Dikembalikan ke HRD')
            ->assertSee('bukti kurang lengkap')
            // Breadcrumb: Dashboard > Kehadiran (hub) > Surat Peringatan.
            ->assertSee(route('hrd.kehadiran.hub'), false)
            ->assertDontSee('Kembali ke Kehadiran');

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.forward', $sp))
            ->assertRedirect();
        $this->assertSame(SuratPeringatan::STATUS_DITERUSKAN_LEGAL, $sp->fresh()->status);
    }

    public function test_legal_issue_is_blocked_when_sp_evidence_is_no_longer_valid(): void
    {
        Storage::fake('private');
        $sp = $this->makeForwardedSp('KRY-A');

        Attendance::query()
            ->where('karyawan_id_karyawan', 'KRY-A')
            ->whereDate('date', '2026-12-08')
            ->update(['status' => 'sakit', 'is_confirmed' => false]);

        $this->actingAs($this->legal)
            ->get(route('legal.suratPeringatan.show', $sp))
            ->assertOk()
            ->assertSee('Bukti alpha untuk SP ini sudah berubah')
            ->assertSee('Penerbitan dikunci');

        $pdf = UploadedFile::fake()->createWithContent('sp.pdf', '%PDF-1.4 dummy');
        $this->actingAs($this->legal)
            ->post(route('legal.suratPeringatan.issue', $sp), ['file' => $pdf])
            ->assertStatus(409);

        $this->assertSame(SuratPeringatan::STATUS_DITERUSKAN_LEGAL, $sp->fresh()->status);
        $this->assertCount(0, Storage::disk('private')->allFiles('surat_peringatan'));
    }

    public function test_hrd_can_cancel_returned_sp_from_the_list_and_route(): void
    {
        $sp = $this->makeForwardedSp('KRY-B');

        $this->actingAs($this->legal)
            ->post(route('legal.suratPeringatan.return', $sp), ['catatan' => 'bukti kurang lengkap'])
            ->assertRedirect();

        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.index'))
            ->assertOk()
            ->assertSee('Dikembalikan ke HRD')
            ->assertSee('bukti kurang lengkap');

        // Decisions moved to the detail page (with a confirm modal).
        $this->actingAs($this->hrd)
            ->get(route('hrd.suratPeringatan.show', $sp))
            ->assertOk()
            ->assertSee(route('hrd.suratPeringatan.cancel', $sp), false)
            ->assertSee('modalKonfirmasiBatalkan', false);

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratPeringatan.cancel', $sp), ['catatan' => 'tidak dilanjutkan'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(SuratPeringatan::STATUS_DIBATALKAN, $sp->fresh()->status);
    }
}
