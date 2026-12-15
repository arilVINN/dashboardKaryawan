<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceAuditLog;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\SuratIzin;
use App\Models\SuratPeringatan;
use App\Queries\HrdAttendanceQuery;
use App\Services\AttendanceReconciler;
use App\Services\SuratPeringatanService;
use App\Support\StatusPalette;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HrdAttendanceController extends Controller
{
    public function index(Request $request, HrdAttendanceQuery $query)
    {
        $filters = [
            'from' => $this->normalizeFilterDate($request->query('from')) ?: now()->startOfMonth()->toDateString(),
            'to' => $this->normalizeFilterDate($request->query('to')) ?: now()->toDateString(),
            'divisi_id' => $request->query('divisi_id'),
            'karyawan_id' => $request->query('karyawan_id'),
            'status' => $request->query('status'),
        ];

        [$dayPaginator, $attendances] = $query->paginateByDay($filters);

        // Period scope label so the summary cards are never mistaken for a
        // full-period recap: the untouched default is month-to-date.
        $fromDate = Carbon::parse($filters['from']);
        $toDate = Carbon::parse($filters['to']);
        $isDefaultPeriod = $fromDate->equalTo($toDate->copy()->startOfMonth()) && $toDate->equalTo(now()->startOfDay());
        $periodRange = $fromDate->locale('id')->translatedFormat('d M Y').' – '.$toDate->locale('id')->translatedFormat('d M Y');
        $periodLabel = $isDefaultPeriod ? 'Bulan berjalan · '.$periodRange : $periodRange;

        // Directors get the HRD monitoring layout but remain read-only; Legal
        // viewers keep their legal routes. Only HRD/superadmin see row actions.
        $user = auth()->user();
        $canManage = (bool) ($user && ($user->hasRole('hrd') || $user->isDirektur()));
        $canAct = (bool) ($user && ($user->hasRole('hrd') || $user->hasRole('superadmin')));

        return view('hrd.daftarKehadiran', [
            'canManage' => $canManage,
            'canAct' => $canAct,
            'spIndexRoute' => $canManage ? route('hrd.suratPeringatan.index') : route('legal.suratPeringatan.index'),
            // Legal viewers share this view but must stay on legal routes.
            'attendanceIndexRoute' => $canManage ? route('hrd.daftarKehadiran') : route('legal.kehadiran'),
            'dashboardUrl' => $canManage ? route('hrd.dashboard') : url('/'),
            'breadcrumbParentText' => $canManage ? 'Kehadiran' : 'Dashboard',
            'breadcrumbParentUrl' => $canManage ? route('hrd.kehadiran.hub') : url('/'),
            'attendances' => $attendances,
            'dayPaginator' => $dayPaginator,
            'rekapRoute' => $canManage ? route('hrd.rekapKehadiran') : route('legal.rekapKehadiran'),
            'sidebarView' => $canManage ? 'component_hrd.sidebar' : 'component.sidebar',
            'periodLabel' => $periodLabel,
            'isStatusFilterActive' => ! empty($filters['status']),
            'counts' => $query->counts($filters),
            'filters' => $filters,
            'divisis' => Divisi::query()->orderBy('nama_divisi')->get(),
            'karyawans' => Karyawan::query()
                ->where('aktif', true)
                ->with('divisi')
                ->orderBy('nama')
                ->get(),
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
            'breadcrumbParentText' => $canManage ? 'Kehadiran' : 'Dashboard',
            'breadcrumbParentUrl' => $canManage ? route('hrd.kehadiran.hub') : url('/'),
            'sidebarView' => $canManage ? 'component_hrd.sidebar' : 'component.sidebar',
            'matrix' => $matrix,
            'workdays' => $workdays,
            'monthStart' => $monthStart,
            'filters' => ['month' => $monthStart->format('Y-m'), 'divisi_id' => $divisiId, 'q' => $search],
            'divisis' => Divisi::query()->orderBy('nama_divisi')->get(),
            'statusOptions' => Attendance::STATUSES,
        ]);
    }

    /**
     * Daily HR sheet: one row per active employee for a date. Approved
     * full-day leave rows arrive locked; everything else is HR-entered.
     */
    public function lembar(Request $request)
    {
        $date = $this->sheetDate($request);
        $isFuture = $date->gt(now()->startOfDay());

        $employees = Karyawan::query()
            ->where('aktif', true)
            ->where(function ($q) use ($date) {
                $q->whereNull('tanggal_masuk')
                    ->orWhereDate('tanggal_masuk', '<=', $date->toDateString());
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('tanggal_keluar')
                    ->orWhereDate('tanggal_keluar', '>=', $date->toDateString());
            })
            ->with('divisi')
            ->orderBy('nama')
            ->get();

        $existing = Attendance::query()
            ->whereIn('karyawan_id_karyawan', $employees->pluck('id_karyawan')->all())
            ->whereDate('date', $date->toDateString())
            ->get()
            ->keyBy('karyawan_id_karyawan');

        $izinMap = $this->approvedIzinForDate($date);

        $rows = $employees->map(function (Karyawan $employee) use ($existing, $izinMap, $date) {
            $izin = $izinMap->get($employee->id_karyawan);
            $attendance = $existing->get($employee->id_karyawan);

            return [
                'employee' => $employee,
                'attendance' => $attendance,
                'izin' => $izin,
                // Any approved izin locks the row: the sheet must never
                // silently disagree with an approved pengajuan.
                'locked' => $izin !== null,
                'default_status' => $attendance?->status ?? ($izin ? $this->defaultStatusForIzin($izin) : 'alpha'),
                'date' => $date,
            ];
        });

        return view('hrd.lembarKehadiran', [
            'rows' => $rows,
            'date' => $date,
            'isFuture' => $isFuture,
            'statusOptions' => Attendance::STATUSES,
            'lateAfter' => config('attendance.late_after', '07:45'),
        ]);
    }

    /**
     * Batch-save one day's sheet in a single transaction. Alpha rows are
     * finalized (confirmed) on save; izin-locked rows are never overwritten.
     */
    public function simpanLembar(Request $request, AttendanceReconciler $reconciler)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.karyawan_id' => ['required', Rule::exists('karyawans', 'id_karyawan')->where('aktif', true), 'distinct'],
            'rows.*.status' => ['required', Rule::in(Attendance::STATUSES)],
            'rows.*.clock_in' => ['nullable', 'date_format:H:i'],
            'rows.*.clock_out' => ['nullable', 'date_format:H:i'],
            'rows.*.keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'])->startOfDay();
        if ($date->gt(now()->startOfDay())) {
            return back()->with('error', 'Tanggal di masa depan tidak dapat diisi.');
        }

        foreach ($validated['rows'] as $row) {
            if (! empty($row['clock_in']) && ! empty($row['clock_out']) && $row['clock_out'] < $row['clock_in']) {
                return back()->withErrors(['rows' => 'Jam pulang tidak boleh sebelum jam masuk.'])->withInput();
            }
        }

        $eligibleIds = Karyawan::query()
            ->where('aktif', true)
            ->whereIn('id_karyawan', array_column($validated['rows'], 'karyawan_id'))
            ->where(function ($q) use ($date) {
                $q->whereNull('tanggal_masuk')
                    ->orWhereDate('tanggal_masuk', '<=', $date->toDateString());
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('tanggal_keluar')
                    ->orWhereDate('tanggal_keluar', '>=', $date->toDateString());
            })
            ->pluck('id_karyawan')
            ->all();

        if (count($eligibleIds) !== count($validated['rows'])) {
            return back()->withErrors(['rows' => 'Ada karyawan yang belum mulai bekerja / sudah keluar pada tanggal ini.'])->withInput();
        }

        $rowEmployeeIds = array_column($validated['rows'], 'karyawan_id');
        $izinMap = $this->approvedIzinForDate($date);
        $finalSpEmployeeIds = SuratPeringatan::query()
            ->whereIn('status', [SuratPeringatan::STATUS_DITERBITKAN, SuratPeringatan::STATUS_SELESAI])
            ->whereIn('karyawan_id_karyawan', $rowEmployeeIds)
            ->whereDate('trigger_start', '<=', $date->toDateString())
            ->whereDate('trigger_end', '>=', $date->toDateString())
            ->pluck('karyawan_id_karyawan')
            ->unique()
            ->values()
            ->all();

        if ($finalSpEmployeeIds !== []) {
            $existingFinal = Attendance::query()
                ->whereIn('karyawan_id_karyawan', $finalSpEmployeeIds)
                ->whereDate('date', $date->toDateString())
                ->get()
                ->keyBy('karyawan_id_karyawan');

            foreach ($validated['rows'] as $row) {
                // Izin-locked rows are never written by the sheet, so a
                // locked disabled input cannot trigger a false conflict.
                if ($izinMap->has($row['karyawan_id']) || ! in_array($row['karyawan_id'], $finalSpEmployeeIds, true)) {
                    continue;
                }

                $existing = $existingFinal->get($row['karyawan_id']);
                if ($existing && $this->sheetRowMatches($existing, $row)) {
                    continue;
                }

                return back()->withErrors([
                    'rows' => 'Data karyawan pada tanggal ini tercakup SP yang sudah diterbitkan/selesai. Bukti SP final tidak dapat diubah dari lembar kehadiran.',
                ])->withInput();
            }
        }

        $changedIds = [];

        try {
            DB::transaction(function () use ($validated, $date, $izinMap, &$changedIds, $reconciler, $finalSpEmployeeIds) {
                foreach ($validated['rows'] as $row) {
                    $karyawanId = $row['karyawan_id'];
                    $izin = $izinMap->get($karyawanId);

                    if ($izin !== null || in_array($karyawanId, $finalSpEmployeeIds, true)) {
                        continue;
                    }

                    $attendance = Attendance::query()
                        ->where('karyawan_id_karyawan', $karyawanId)
                        ->whereDate('date', $date->toDateString())
                        ->first() ?: new Attendance([
                            'karyawan_id_karyawan' => $karyawanId,
                            'date' => $date->toDateString(),
                        ]);

                    $newValues = [
                        'status' => $row['status'],
                        'clock_in' => $row['clock_in'] ?? null,
                        'clock_out' => $row['clock_out'] ?? null,
                        'keterangan' => $row['keterangan'] ?? null,
                        'source' => 'manual_hr',
                        'updated_by' => auth()->id(),
                        'is_confirmed' => $row['status'] === 'alpha',
                        'confirmed_by' => $row['status'] === 'alpha' ? auth()->id() : null,
                        'confirmed_at' => $row['status'] === 'alpha' ? now() : null,
                    ];

                    $changes = [];
                    foreach ($newValues as $field => $value) {
                        $old = $attendance->getAttribute($field);
                        $oldNorm = $old === null ? null : (string) $old;
                        $newNorm = $value === null ? null : (string) $value;
                        if ($oldNorm !== $newNorm) {
                            $changes[$field] = ['old' => $oldNorm, 'new' => $newNorm];
                        }
                    }

                    $attendance->fill($newValues);
                    $attendance->save();

                    if ($changes !== []) {
                        AttendanceAuditLog::create([
                            'attendance_id' => $attendance->id,
                            'karyawan_id_karyawan' => $karyawanId,
                            'date' => $date->toDateString(),
                            'changes' => $changes,
                            'user_id' => auth()->id(),
                        ]);
                        $changedIds[$karyawanId] = $newValues;
                    }
                }

                // Same transaction as the sheet rows: an izin overlay, SP
                // invalidation, and candidate detection cannot drift from the sheet.
                $reconciler->reconcileRange($date, $date, array_column($validated['rows'], 'karyawan_id'));
                $reconciler->invalidateStaleSuratPeringatan();
                $reconciler->detectSpCandidates();
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal menyimpan lembar kehadiran. Tidak ada perubahan yang disimpan.')->withInput();
        }

        foreach ($changedIds as $karyawanId => $values) {
            $label = StatusPalette::attendance($values['status'])['label'] ?? $values['status'];
            $note = $values['keterangan'] ? ': '.$values['keterangan'] : '';
            $this->notifyEmployeeKaryawan(
                $karyawanId,
                'Absensi dicatat HRD',
                "Absensi {$date->format('d M Y')} dicatat sebagai {$label}{$note}"
            );
        }

        return redirect()->route('hrd.lembarKehadiran', ['date' => $date->toDateString()])
            ->with('success', 'Lembar kehadiran '.count($changedIds).' karyawan disimpan.');
    }

    private function sheetRowMatches(Attendance $existing, array $row): bool
    {
        $time = fn ($value) => filled($value) ? substr((string) $value, 0, 5) : null;
        $text = fn ($value) => filled($value) ? (string) $value : null;

        return $existing->status === $row['status']
            && $time($existing->clock_in) === $time($row['clock_in'] ?? null)
            && $time($existing->clock_out) === $time($row['clock_out'] ?? null)
            && $text($existing->keterangan) === $text($row['keterangan'] ?? null);
    }

    private function sheetDate(Request $request): Carbon
    {
        $normalized = $this->normalizeFilterDate($request->query('date'));

        return $normalized ? Carbon::parse($normalized)->startOfDay() : now()->startOfDay();
    }

    /**
     * Approved leave covering the given date, keyed by employee.
     */
    private function approvedIzinForDate(Carbon $date): Collection
    {
        return SuratIzin::query()
            ->where('status', 'Disetujui')
            ->whereNotNull('tanggal_mulai')
            ->whereNotNull('tanggal_selesai')
            ->whereDate('tanggal_mulai', '<=', $date->toDateString())
            ->whereDate('tanggal_selesai', '>=', $date->toDateString())
            ->get()
            ->groupBy('karyawan_id_karyawan')
            ->map(fn ($group) => $group->first());
    }

    private function defaultStatusForIzin(SuratIzin $izin): string
    {
        return match (true) {
            $izin->jenis_izin === 'Lupa Absen', $izin->jenis_izin === 'Pulang Lebih Awal' => 'hadir',
            $izin->jenis_izin === 'Datang Terlambat' => 'terlambat',
            $izin->jenis_izin === 'Sakit' => 'sakit',
            ($izin->kategori_pengajuan ?? '') === 'Cuti' => 'cuti',
            ($izin->kategori_pengajuan ?? '') === 'Dinas Luar' => 'dinas',
            default => 'izin',
        };
    }

    /**
     * Kehadiran hub: today's summary + entry points to the daily monitor,
     * monthly recap, daily input sheet, and SP list.
     */
    public function hub()
    {
        return view('hrd.kehadiranHub', [
            'kandidatCount' => SuratPeringatan::query()
                ->where('status', SuratPeringatan::STATUS_KANDIDAT)
                ->count(),
        ]);
    }

    /**
     * Accept ISO (yyyy-mm-dd) or the displayed dd MMM yyyy (Indonesian month
     * abbreviations, e.g. "07 Des 2026") and normalize to ISO for queries.
     */
    private function normalizeFilterDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            // fall through to the Indonesian display format
        }

        $months = [
            'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'jun' => 6,
            'jul' => 7, 'agu' => 8, 'sep' => 9, 'okt' => 10, 'nov' => 11, 'des' => 12,
            // English abbreviations as fallback
            'may' => 5, 'aug' => 8, 'oct' => 10, 'dec' => 12,
        ];

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]{3,9})\.?\s+(\d{4})$/', $value, $m)) {
            $month = $months[strtolower(substr($m[2], 0, 3))] ?? null;
            if ($month) {
                try {
                    return Carbon::create((int) $m[3], $month, (int) $m[1])->toDateString();
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        return null;
    }

    public function suratPeringatanPage(Request $request)
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q'));

        $statusOptions = collect(StatusPalette::SP_STATUSES)
            ->except([SuratPeringatan::STATUS_DIBATALKAN])
            ->all();

        $suratPeringatans = SuratPeringatan::query()
            ->with(['karyawan.divisi', 'legalKaryawan'])
            ->where('status', '!=', SuratPeringatan::STATUS_DIBATALKAN)
            ->when(array_key_exists((string) $status, $statusOptions),
                fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('karyawan', fn ($k) => $k->whereRaw('LOWER(nama) LIKE ?', ['%'.mb_strtolower($search).'%']));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $suratPeringatans->getCollection()->transform(function (SuratPeringatan $sp) {
            if (in_array($sp->status, SuratPeringatanService::HRD_DECIDABLE, true)) {
                $sp->setAttribute('evidence_valid', $sp->hasValidEvidence());
            }

            return $sp;
        });

        $user = auth()->user();
        $canAct = (bool) ($user && ($user->hasRole('hrd') || $user->hasRole('superadmin')));

        // Counts over the whole list (unfiltered) so header badges stay stable.
        $statusCounts = SuratPeringatan::query()
            ->where('status', '!=', SuratPeringatan::STATUS_DIBATALKAN)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        return view('hrd.daftarSuratPeringatan', [
            'suratPeringatans' => $suratPeringatans,
            'kandidatCount' => $statusCounts[SuratPeringatan::STATUS_KANDIDAT] ?? 0,
            'statusCounts' => $statusCounts,
            'statusOptions' => $statusOptions,
            'filters' => ['status' => $status, 'q' => $search],
            'canAct' => $canAct,
        ]);
    }

    /**
     * HRD view of one SP with its evidence, so forwarding/cancelling is an
     * informed decision (mirrors the Legal detail page).
     */
    public function showSuratPeringatan(SuratPeringatan $suratPeringatan)
    {
        $user = auth()->user();
        $canAct = (bool) ($user && ($user->hasRole('hrd') || $user->hasRole('superadmin')));

        $suratPeringatan->load(['karyawan.divisi', 'legalKaryawan']);

        $attendances = Attendance::query()
            ->with('suratIzin')
            ->whereIn('id', $suratPeringatan->attendance_ids ?? [])
            ->orderBy('date')
            ->get();

        return view('hrd.detailSuratPeringatan', [
            'suratPeringatan' => $suratPeringatan,
            'attendances' => $attendances,
            'evidenceValid' => $suratPeringatan->hasValidEvidence(),
            'canAct' => $canAct,
        ]);
    }

    public function confirmAlpha(Attendance $attendance, AttendanceReconciler $reconciler)
    {
        $changed = DB::transaction(function () use ($attendance, $reconciler): bool {
            $fresh = Attendance::query()
                ->whereKey($attendance->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($fresh->status !== 'alpha' || $fresh->is_confirmed) {
                return false;
            }

            $fresh->update([
                'is_confirmed' => true,
                'confirmed_by' => auth()->id(),
                'confirmed_at' => now(),
            ]);

            AttendanceAuditLog::create([
                'attendance_id' => $fresh->id,
                'karyawan_id_karyawan' => $fresh->karyawan_id_karyawan,
                'date' => $fresh->date->toDateString(),
                'changes' => [
                    'is_confirmed' => ['old' => '0', 'new' => '1'],
                    'confirmed_by' => ['old' => null, 'new' => (string) auth()->id()],
                    'confirmed_at' => ['old' => null, 'new' => now()->toDateTimeString()],
                ],
                'user_id' => auth()->id(),
            ]);

            $reconciler->detectSpCandidates();

            return true;
        });

        abort_unless($changed, 409, 'Data bukan alpha yang belum dikonfirmasi.');

        return back()->with('success', 'Alpha dikonfirmasi.');
    }

    public function cancelConfirmAlpha(Attendance $attendance, AttendanceReconciler $reconciler)
    {
        $changed = DB::transaction(function () use ($attendance, $reconciler): bool {
            $fresh = Attendance::query()
                ->whereKey($attendance->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($fresh->status !== 'alpha' || ! $fresh->is_confirmed) {
                return false;
            }

            $coveredByFinalSp = SuratPeringatan::query()
                ->where('karyawan_id_karyawan', $fresh->karyawan_id_karyawan)
                ->whereIn('status', [SuratPeringatan::STATUS_DITERBITKAN, SuratPeringatan::STATUS_SELESAI])
                ->whereDate('trigger_start', '<=', $fresh->date->toDateString())
                ->whereDate('trigger_end', '>=', $fresh->date->toDateString())
                ->exists();

            abort_if($coveredByFinalSp, 409, 'Tanggal ini sudah masuk SP yang diterbitkan/selesai. Bukti SP final tidak dapat diubah.');

            $oldConfirmedBy = $fresh->confirmed_by;
            $oldConfirmedAt = $fresh->confirmed_at?->toDateTimeString();

            $fresh->update([
                'is_confirmed' => false,
                'confirmed_by' => null,
                'confirmed_at' => null,
            ]);

            AttendanceAuditLog::create([
                'attendance_id' => $fresh->id,
                'karyawan_id_karyawan' => $fresh->karyawan_id_karyawan,
                'date' => $fresh->date->toDateString(),
                'changes' => [
                    'is_confirmed' => ['old' => '1', 'new' => '0'],
                    'confirmed_by' => ['old' => $oldConfirmedBy, 'new' => null],
                    'confirmed_at' => ['old' => $oldConfirmedAt, 'new' => null],
                ],
                'user_id' => auth()->id(),
            ]);

            // An unconfirmed alpha invalidates candidate/returned SPs and
            // sends a forwarded SP back to HRD in the same transaction.
            // Issued SPs stay final (blocked above).
            $reconciler->invalidateStaleSuratPeringatan();

            return true;
        });

        abort_unless($changed, 409, 'Alpha belum dikonfirmasi.');

        return back()->with('success', 'Konfirmasi alpha dibatalkan.');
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

    public function forwardToLegal(Request $request, SuratPeringatan $suratPeringatan, SuratPeringatanService $suratPeringatanService)
    {
        // Legal is a jabatan/divisi in this app, not a login role: forward to
        // the (first) active employee holding a legal position.
        $legal = Karyawan::query()
            ->where('aktif', true)
            ->with('divisi')
            ->orderBy('nama')
            ->get()
            ->first(fn (Karyawan $k) => $k->isLegal());

        if (! $legal) {
            return back()->with('error', 'Belum ada karyawan Legal aktif. SP belum diteruskan.');
        }

        $fresh = $suratPeringatanService->forward($suratPeringatan, (string) auth()->id(), $legal);
        $fresh->loadMissing('karyawan');

        if ($legal->user) {
            Notifikasi::create([
                'id_notifikasi' => Notifikasi::generateId(),
                'judul_notifikasi' => 'SP karyawan diteruskan ke Legal',
                'isi_notif' => "Surat peringatan untuk {$fresh->karyawan?->nama} ({$fresh->trigger_start?->format('d M Y')} s/d {$fresh->trigger_end?->format('d M Y')}) telah dikonfirmasi HRD dan diteruskan ke Legal.",
                'related_type' => Notifikasi::RELATED_SURAT_PERINGATAN,
                'related_id' => (string) $fresh->id,
                'tanggal_notifikasi' => now()->toDateString(),
                'user_id_user' => $legal->user->id_user,
            ]);
        }

        return back()->with('success', "SP diteruskan ke Legal ({$legal->nama}).");
    }

    public function cancelSp(Request $request, SuratPeringatan $suratPeringatan, SuratPeringatanService $suratPeringatanService)
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $suratPeringatanService->cancel($suratPeringatan, $validated['catatan'] ?? null);

        return back()->with('success', 'SP dibatalkan.');
    }
}
