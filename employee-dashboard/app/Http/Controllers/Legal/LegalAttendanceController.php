<?php

namespace App\Http\Controllers\Legal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Hrd\HrdAttendanceController;
use App\Models\Attendance;
use App\Models\Notifikasi;
use App\Models\SuratPeringatan;
use App\Queries\HrdAttendanceQuery;
use App\Services\AttendanceReconciler;
use App\Services\SuratPeringatanService;
use App\Support\StatusPalette;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LegalAttendanceController extends Controller
{
    /**
     * Read-only attendance monitoring: reuse the HRD attendance page data,
     * with management actions hidden (canManage=false for Legal viewers).
     */
    public function monitoring(Request $request, HrdAttendanceQuery $query)
    {
        $view = app(HrdAttendanceController::class)->index($request, $query);

        return $view->with([
            'spCandidateCount' => $this->assignedPendingQuery()->count(),
            // Legal has no candidates; the card shows their SP queue instead.
            'spCardLabel' => 'SP Menunggu',
            'sidebarView' => 'component.sidebar',
        ]);
    }

    /**
     * Read-only monthly matrix for Legal (same data as HRD recap).
     */
    public function rekap(Request $request, AttendanceReconciler $reconciler)
    {
        return app(HrdAttendanceController::class)
            ->rekap($request, $reconciler)
            ->with(['sidebarView' => 'component.sidebar']);
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q'));

        // Cancelled SPs never reach Legal, so they're not filterable here.
        $statusOptions = collect(StatusPalette::SP_STATUSES)
            ->except([SuratPeringatan::STATUS_DIBATALKAN])
            ->all();

        $suratPeringatans = $this->assignedQuery()
            ->when(array_key_exists((string) $status, $statusOptions),
                fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('karyawan', fn ($k) => $k->whereRaw('LOWER(nama) LIKE ?', ['%'.mb_strtolower($search).'%']));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Counts over the whole assigned set (unfiltered) so badges are stable.
        $statusCounts = $this->assignedQuery()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        return view('legal.suratPeringatan', [
            'suratPeringatans' => $suratPeringatans,
            'pendingCount' => $statusCounts['diteruskan_legal'] ?? 0,
            'statusCounts' => $statusCounts,
            'filters' => ['status' => $status, 'q' => $search],
            'statusOptions' => $statusOptions,
        ]);
    }

    public function show(SuratPeringatan $suratPeringatan)
    {
        $this->authorizeAssignee($suratPeringatan);

        $suratPeringatan->load(['karyawan.divisi', 'legalKaryawan']);

        $attendances = Attendance::query()
            ->with('suratIzin')
            ->whereIn('id', $suratPeringatan->attendance_ids ?? [])
            ->orderBy('date')
            ->get();

        $evidenceValid = $suratPeringatan->hasValidEvidence();

        return view('legal.detailSuratPeringatan', compact('suratPeringatan', 'attendances', 'evidenceValid'));
    }

    public function issue(Request $request, SuratPeringatan $suratPeringatan, SuratPeringatanService $suratPeringatanService)
    {
        $this->authorizeAssignee($suratPeringatan);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $path = $request->file('file')->store('surat_peringatan', 'private');

        try {
            $fresh = $suratPeringatanService->issue($suratPeringatan, $path);
        } catch (\Throwable $e) {
            Storage::disk('private')->delete($path);

            throw $e;
        }

        $fresh->loadMissing('karyawan');

        $this->notifyUser(
            $fresh->forwarded_by,
            'SP diterbitkan Legal',
            "Surat peringatan untuk {$fresh->karyawan?->nama} telah diterbitkan Legal dan dapat dilihat di halaman Surat Peringatan.",
            Notifikasi::RELATED_SURAT_PERINGATAN,
            (string) $fresh->id
        );

        return back()->with('success', 'Surat peringatan diterbitkan.');
    }

    public function complete(SuratPeringatan $suratPeringatan, SuratPeringatanService $suratPeringatanService)
    {
        $this->authorizeAssignee($suratPeringatan);

        $fresh = $suratPeringatanService->complete($suratPeringatan);
        $fresh->loadMissing('karyawan');

        $this->notifyUser(
            $fresh->forwarded_by,
            'SP selesai',
            "Proses surat peringatan untuk {$fresh->karyawan?->nama} telah selesai di Legal.",
            Notifikasi::RELATED_SURAT_PERINGATAN,
            (string) $fresh->id
        );

        return back()->with('success', 'Surat peringatan ditandai selesai.');
    }

    public function returnToHrd(Request $request, SuratPeringatan $suratPeringatan, SuratPeringatanService $suratPeringatanService)
    {
        $this->authorizeAssignee($suratPeringatan);

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        $fresh = $suratPeringatanService->returnToHrd($suratPeringatan, $validated['catatan']);
        $fresh->loadMissing('karyawan');

        $this->notifyUser(
            $fresh->forwarded_by,
            'SP dikembalikan Legal ke HRD',
            "Surat peringatan untuk {$fresh->karyawan?->nama} dikembalikan Legal: {$validated['catatan']}",
            Notifikasi::RELATED_SURAT_PERINGATAN,
            (string) $fresh->id
        );

        return back()->with('success', 'Surat peringatan dikembalikan ke HRD.');
    }

    public function file(SuratPeringatan $suratPeringatan): StreamedResponse
    {
        $user = auth()->user();
        $isHr = $user && ($user->hasRole('hrd') || $user->isDirektur());
        $isAssignee = $user?->karyawan && $suratPeringatan->legal_karyawan_id_karyawan === $user->karyawan->id_karyawan;
        abort_unless($isHr || $isAssignee, 403);

        if (! $suratPeringatan->file || ! Storage::disk('private')->exists($suratPeringatan->file)) {
            abort(404, 'File surat peringatan tidak ditemukan.');
        }

        return Storage::disk('private')->response(
            $suratPeringatan->file,
            'surat-peringatan-'.$suratPeringatan->id.'.pdf',
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'],
        );
    }

    private function assignedQuery()
    {
        $karyawanId = auth()->user()?->karyawan?->id_karyawan;

        return SuratPeringatan::query()
            ->with(['karyawan.divisi', 'legalKaryawan'])
            ->where('status', '!=', SuratPeringatan::STATUS_DIBATALKAN)
            ->where(function ($q) use ($karyawanId) {
                $q->where('legal_karyawan_id_karyawan', $karyawanId)
                    ->orWhere(function ($inner) {
                        $inner->whereNull('legal_karyawan_id_karyawan')
                            ->where('status', SuratPeringatan::STATUS_DITERUSKAN_LEGAL);
                    });
            });
    }

    private function assignedPendingQuery()
    {
        return $this->assignedQuery()
            ->where('status', SuratPeringatan::STATUS_DITERUSKAN_LEGAL);
    }

    private function authorizeAssignee(SuratPeringatan $suratPeringatan): void
    {
        $karyawanId = auth()->user()?->karyawan?->id_karyawan;
        $isAssignee = $karyawanId !== null && $suratPeringatan->legal_karyawan_id_karyawan === $karyawanId;
        $isUnassignedForwarded = $suratPeringatan->legal_karyawan_id_karyawan === null
            && $suratPeringatan->status === SuratPeringatan::STATUS_DITERUSKAN_LEGAL;

        abort_unless($isAssignee || $isUnassignedForwarded, 403);
    }

    private function notifyUser(
        ?string $userId,
        string $judul,
        string $isi,
        ?string $relatedType = null,
        ?string $relatedId = null,
    ): void {
        if (! $userId) {
            return;
        }

        Notifikasi::create([
            'id_notifikasi' => Notifikasi::generateId(),
            'judul_notifikasi' => $judul,
            'isi_notif' => $isi,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $userId,
        ]);
    }
}
