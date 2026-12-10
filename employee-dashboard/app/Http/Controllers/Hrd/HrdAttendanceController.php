<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceImport;
use App\Models\AttendancePunch;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\SuratPeringatan;
use App\Queries\HrdAttendanceQuery;
use App\Services\AttendanceReconciler;
use App\Services\FingerprintAttendanceImporter;
use App\Support\StatusPalette;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HrdAttendanceController extends Controller
{
    public function index(Request $request, HrdAttendanceQuery $query)
    {
        $filters = [
            'from' => $request->query('from') ?: now()->startOfMonth()->toDateString(),
            'to' => $request->query('to') ?: now()->toDateString(),
            'divisi_id' => $request->query('divisi_id'),
            'karyawan_id' => $request->query('karyawan_id'),
            'status' => $request->query('status'),
        ];

        [$dayPaginator, $attendances] = $query->paginateByDay($filters);

        // HRD (and directors) manage attendance; Legal viewers are read-only.
        $user = auth()->user();
        $canManage = (bool) ($user && ($user->hasRole('hrd') || $user->isDirektur()));

        return view('hrd.daftarKehadiran', [
            'canManage' => $canManage,
            'spIndexRoute' => $canManage ? route('hrd.suratPeringatan.index') : route('legal.suratPeringatan.index'),
            // Legal viewers share this view but must stay on legal routes.
            'attendanceIndexRoute' => $canManage ? route('hrd.daftarKehadiran') : route('legal.kehadiran'),
            'dashboardUrl' => $canManage ? route('hrd.dashboard') : url('/'),
            'attendances' => $attendances,
            'dayPaginator' => $dayPaginator,
            'rekapRoute' => $canManage ? route('hrd.rekapKehadiran') : route('legal.rekapKehadiran'),
            'sidebarView' => $canManage ? 'component_hrd.sidebar' : 'component.sidebar',
            'counts' => $query->counts($filters),
            'filters' => $filters,
            'divisis' => Divisi::query()->orderBy('nama_divisi')->get(),
            'karyawans' => Karyawan::query()
                ->where('aktif', true)
                ->with('divisi')
                ->orderBy('nama')
                ->get(),
            'karyawansWithoutFingerprint' => $canManage
                ? Karyawan::query()
                    ->where('aktif', true)
                    ->whereNull('fingerprint_id')
                    ->orderBy('nama')
                    ->get()
                : collect(),
            'imports' => $canManage
                ? AttendanceImport::query()
                    ->with('uploader')
                    ->latest()
                    ->limit(5)
                    ->get()
                : collect(),
            'spCandidateCount' => SuratPeringatan::query()
                ->where('status', SuratPeringatan::STATUS_KANDIDAT)
                ->count(),
            'spCardLabel' => 'Kandidat SP',
            'showSpCard' => true,
            'statusOptions' => Attendance::STATUSES,
        ]);
    }

    /**
     * Monthly matrix: employees × workdays with per-employee totals.
     * Shared read-only with Legal via LegalAttendanceController::rekap().
     */
    public function rekap(Request $request, AttendanceReconciler $reconciler)
    {
        $month = $request->query('month');
        try {
            $monthStart = is_string($month) && $month !== ''
                ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
                : now()->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        $divisiId = $request->query('divisi_id');
        $search = $request->query('q');

        $user = auth()->user();
        $canManage = (bool) ($user && ($user->hasRole('hrd') || $user->isDirektur()));

        // Workday columns: Mon–Sat minus holidays, and never future days.
        $holidaySet = $reconciler->holidaySet($monthStart, $monthEnd);
        $today = now()->startOfDay();
        $workdays = [];
        for ($d = $monthStart->copy(); $d->lte($monthEnd); $d->addDay()) {
            if (! $reconciler->isWorkday($d, $holidaySet) || $d->gt($today)) {
                continue;
            }
            $workdays[] = $d->copy();
        }

        $employees = Karyawan::query()
            ->where('aktif', true)
            ->with('divisi')
            ->when($divisiId, fn ($q) => $q->where('divisi_id_divisi', $divisiId))
            ->when($search, fn ($q) => $q->whereRaw('LOWER(nama) LIKE ?', ['%'.mb_strtolower($search).'%']))
            ->orderBy('nama')
            ->get();

        $attendanceRows = $employees->isEmpty()
            ? collect()
            : Attendance::query()
                ->with('suratIzin')
                ->whereIn('karyawan_id_karyawan', $employees->pluck('id_karyawan')->all())
                ->whereDate('date', '>=', $monthStart->toDateString())
                ->whereDate('date', '<=', $monthEnd->toDateString())
                ->get()
                ->keyBy(fn (Attendance $a) => $a->karyawan_id_karyawan.'|'.$a->date->toDateString());

        $matrix = [];
        foreach ($employees as $employee) {
            $totals = array_fill_keys(Attendance::STATUSES, 0);
            $cells = [];

            foreach ($workdays as $day) {
                $attendance = $attendanceRows->get($employee->id_karyawan.'|'.$day->toDateString());
                $cells[$day->toDateString()] = $attendance;
                if ($attendance) {
                    $totals[$attendance->status] = ($totals[$attendance->status] ?? 0) + 1;
                }
            }

            $present = $totals['hadir'] + $totals['terlambat'];
            $matrix[] = [
                'employee' => $employee,
                'cells' => $cells,
                'totals' => $totals,
                'percentage' => count($workdays) > 0 ? (int) round($present / count($workdays) * 100) : 0,
            ];
        }

        return view('hrd.rekapKehadiran', [
            'canManage' => $canManage,
            'dashboardUrl' => $canManage ? route('hrd.dashboard') : url('/'),
            'attendanceIndexRoute' => $canManage ? route('hrd.daftarKehadiran') : route('legal.kehadiran'),
            'rekapRoute' => $canManage ? route('hrd.rekapKehadiran') : route('legal.rekapKehadiran'),
            'sidebarView' => $canManage ? 'component_hrd.sidebar' : 'component.sidebar',
            'matrix' => $matrix,
            'workdays' => $workdays,
            'monthStart' => $monthStart,
            'filters' => ['month' => $monthStart->format('Y-m'), 'divisi_id' => $divisiId, 'q' => $search],
            'divisis' => Divisi::query()->orderBy('nama_divisi')->get(),
            'statusOptions' => Attendance::STATUSES,
        ]);
    }

    public function suratPeringatanPage()
    {
        $suratPeringatans = SuratPeringatan::query()
            ->with(['karyawan.divisi', 'legalKaryawan'])
            ->where('status', '!=', SuratPeringatan::STATUS_DIBATALKAN)
            ->latest()
            ->paginate(15);

        // Counted over the full table, not just the current page.
        $kandidatCount = SuratPeringatan::query()
            ->where('status', SuratPeringatan::STATUS_KANDIDAT)
            ->count();

        return view('hrd.daftarSuratPeringatan', compact('suratPeringatans', 'kandidatCount'));
    }

    public function import(Request $request, FingerprintAttendanceImporter $importer, AttendanceReconciler $reconciler)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:10240'],
        ]);

        $file = $request->file('file');

        $import = AttendanceImport::create([
            'file_name' => $file->getClientOriginalName(),
            'uploaded_by' => auth()->id(),
        ]);

        try {
            $rows = $importer->parseFile($file);
            $stats = $importer->importRows($rows, $import);
        } catch (\Throwable $e) {
            $import->delete();
            report($e);

            $reason = $e instanceof \InvalidArgumentException
                ? $e->getMessage()
                : 'format file tidak sesuai atau rusak.';

            return back()->with('error', 'File tidak dapat dibaca: '.$reason);
        }

        if ($stats['period_from'] && $stats['period_to']) {
            $reconciler->reconcileRange(
                Carbon::parse($stats['period_from']),
                Carbon::parse($stats['period_to'])
            );
            $reconciler->pruneInvalidCandidates();
            $reconciler->detectSpCandidates();
        }

        $message = "Impor selesai: {$stats['mapped_rows']} baris terpetakan";
        if ($stats['unmapped_rows'] > 0) {
            $message .= ", {$stats['unmapped_rows']} baris PIN tidak dikenal (".implode(', ', $stats['unmapped_pins']).')';
        }
        $message .= '.';

        return back()->with('success', $message);
    }

    public function storeManualPunch(Request $request, AttendanceReconciler $reconciler)
    {
        $validated = $request->validate([
            'karyawan_id' => ['required', Rule::exists('karyawans', 'id_karyawan')],
            'date' => ['required', 'date'],
            'clock_in' => ['nullable', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
            'note' => ['required', 'string', 'max:500'],
        ]);

        if (empty($validated['clock_in']) && empty($validated['clock_out'])) {
            return back()->withErrors(['clock_in' => 'Isi minimal jam masuk atau jam pulang.'])->withInput();
        }

        // Replace this employee's manual entries for that date so re-submitting
        // corrects the record instead of piling up duplicate punches.
        AttendancePunch::query()
            ->where('karyawan_id_karyawan', $validated['karyawan_id'])
            ->where('source', AttendancePunch::SOURCE_MANUAL_HR)
            ->whereDate('occurred_at', $validated['date'])
            ->delete();

        foreach ([AttendancePunch::TYPE_IN => 'clock_in', AttendancePunch::TYPE_OUT => 'clock_out'] as $type => $field) {
            if (! empty($validated[$field])) {
                AttendancePunch::create([
                    'karyawan_id_karyawan' => $validated['karyawan_id'],
                    'type' => $type,
                    'occurred_at' => Carbon::parse($validated['date'].' '.$validated[$field].':00'),
                    'source' => AttendancePunch::SOURCE_MANUAL_HR,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent() ? substr($request->userAgent(), 0, 500) : null,
                    'recorded_by' => auth()->id(),
                    'note' => $validated['note'],
                ]);
            }
        }

        $date = Carbon::parse($validated['date']);
        $reconciler->reconcileRange($date, $date, [$validated['karyawan_id']]);
        $reconciler->pruneInvalidCandidates();
        $reconciler->detectSpCandidates();

        $this->notifyEmployeeKaryawan(
            $validated['karyawan_id'],
            'Absensi manual dicatat HRD',
            "HRD mencatat absensi manual untuk {$date->format('d M Y')}: {$validated['note']}"
        );

        return back()->with('success', 'Absensi manual tersimpan.');
    }

    public function mapFingerprint(Request $request)
    {
        $validated = $request->validate([
            'karyawan_id' => ['required', Rule::exists('karyawans', 'id_karyawan')],
            'fingerprint_id' => [
                'required', 'string', 'max:50',
                Rule::unique('karyawans', 'fingerprint_id'),
            ],
        ]);

        Karyawan::whereKey($validated['karyawan_id'])
            ->update(['fingerprint_id' => $validated['fingerprint_id']]);

        return back()->with('success', 'PIN fingerprint berhasil dipetakan. Impor ulang file untuk mengisi data.');
    }

    public function confirmAlpha(Attendance $attendance, AttendanceReconciler $reconciler)
    {
        abort_unless($attendance->status === 'alpha' && ! $attendance->is_confirmed, 409, 'Data bukan alpha yang belum dikonfirmasi.');

        $attendance->update([
            'is_confirmed' => true,
            'confirmed_by' => auth()->id(),
            'confirmed_at' => now(),
        ]);

        $reconciler->detectSpCandidates();

        return back()->with('success', 'Alpha dikonfirmasi.');
    }

    public function cancelConfirmAlpha(Attendance $attendance)
    {
        abort_unless($attendance->is_confirmed, 409, 'Alpha belum dikonfirmasi.');

        $coveredBySp = SuratPeringatan::query()
            ->where('karyawan_id_karyawan', $attendance->karyawan_id_karyawan)
            ->where('status', '!=', SuratPeringatan::STATUS_DIBATALKAN)
            ->whereDate('trigger_start', '<=', $attendance->date)
            ->whereDate('trigger_end', '>=', $attendance->date)
            ->exists();

        abort_unless(! $coveredBySp, 409, 'Tanggal ini sudah masuk kandidat SP. Batalkan SP terlebih dahulu.');

        $attendance->update([
            'is_confirmed' => false,
            'confirmed_by' => null,
            'confirmed_at' => null,
        ]);

        return back()->with('success', 'Konfirmasi alpha dibatalkan.');
    }

    public function overrideStatus(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Attendance::STATUSES)],
            'note' => ['required', 'string', 'max:500'],
        ]);

        $attendance->update([
            'manual_status' => $validated['status'],
            'manual_status_by' => auth()->id(),
            'manual_status_at' => now(),
            'manual_note' => $validated['note'],
        ]);

        $label = StatusPalette::attendance($validated['status'])['label'] ?? $validated['status'];
        $this->notifyEmployeeKaryawan(
            $attendance->karyawan_id_karyawan,
            'Status kehadiran diubah HRD',
            "Status kehadiran {$attendance->date?->format('d M Y')} diubah menjadi {$label}: {$validated['note']}"
        );

        return back()->with('success', 'Status kehadiran diubah manual.');
    }

    private function notifyEmployeeKaryawan(string $karyawanId, string $judul, string $isi): void
    {
        $employee = Karyawan::with('user')->find($karyawanId);

        if (! $employee?->user) {
            return;
        }

        Notifikasi::create([
            'id_notifikasi' => Notifikasi::generateId(),
            'judul_notifikasi' => $judul,
            'isi_notif' => $isi,
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $employee->user->id_user,
        ]);
    }

    public function forwardToLegal(Request $request, SuratPeringatan $suratPeringatan)
    {
        abort_unless(
            in_array($suratPeringatan->status, [SuratPeringatan::STATUS_KANDIDAT, SuratPeringatan::STATUS_KEMBALI_KE_HRD], true),
            409,
            'SP sudah diteruskan atau dibatalkan.'
        );

        // Legal is a jabatan/divisi in this app, not a login role: forward to
        // the (first) active employee holding a legal position.
        $legal = Karyawan::query()
            ->where('aktif', true)
            ->with('divisi')
            ->orderBy('nama')
            ->get()
            ->first(fn (Karyawan $k) => $k->isLegal());

        $suratPeringatan->update([
            'status' => SuratPeringatan::STATUS_DITERUSKAN_LEGAL,
            'forwarded_by' => auth()->id(),
            'forwarded_to_legal_at' => now(),
            'legal_karyawan_id_karyawan' => $legal?->id_karyawan,
            'sp_number' => $suratPeringatan->sp_number ?: 'SP-'.$suratPeringatan->id,
            // Clear the previous return note so it doesn't linger after
            // re-forwarding.
            'catatan' => null,
            'issued_at' => null,
            'file' => null,
        ]);

        if ($legal?->user) {
            Notifikasi::create([
                'id_notifikasi' => Notifikasi::generateId(),
                'judul_notifikasi' => 'SP karyawan diteruskan ke Legal',
                'isi_notif' => "Surat peringatan untuk {$suratPeringatan->karyawan?->nama} ({$suratPeringatan->trigger_start?->format('d M Y')} s/d {$suratPeringatan->trigger_end?->format('d M Y')}) telah dikonfirmasi HRD dan diteruskan ke Legal.",
                'related_type' => Notifikasi::RELATED_SURAT_PERINGATAN,
                'related_id' => (string) $suratPeringatan->id,
                'tanggal_notifikasi' => now()->toDateString(),
                'user_id_user' => $legal->user->id_user,
            ]);
        }

        return back()->with('success', 'SP diteruskan ke Legal'.($legal ? " ({$legal->nama})" : '').'.');
    }

    public function cancelSp(Request $request, SuratPeringatan $suratPeringatan)
    {
        abort_unless(
            in_array($suratPeringatan->status, [SuratPeringatan::STATUS_KANDIDAT, SuratPeringatan::STATUS_KEMBALI_KE_HRD], true),
            409,
            'SP yang sudah diteruskan tidak dapat dibatalkan dari sini.'
        );

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $suratPeringatan->update([
            'status' => SuratPeringatan::STATUS_DIBATALKAN,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return back()->with('success', 'Kandidat SP dibatalkan.');
    }
}
