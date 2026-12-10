<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendancePunch;
use App\Models\Holiday;
use App\Models\Karyawan;
use App\Models\SuratIzin;
use App\Models\SuratPeringatan;
use App\Support\Geofence;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceReconciler
{
    /**
     * Holiday dates (Y-m-d) that count as days off for the given range.
     *
     * @return array<string, true>
     */
    public function holidaySet(Carbon $from, Carbon $to): array
    {
        $rows = Holiday::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->where(function ($q) {
                $q->whereNull('type')
                    ->orWhereIn('type', Holiday::DAY_OFF_TYPES);
            })
            ->pluck('date');

        $set = [];
        foreach ($rows as $date) {
            $set[Carbon::parse($date)->toDateString()] = true;
        }

        return $set;
    }

    /**
     * @param  array<string, true>  $holidaySet
     */
    public function isWorkday(Carbon $date, array $holidaySet): bool
    {
        $workdays = config('attendance.workday_iso_days', [1, 2, 3, 4, 5, 6]);

        return in_array($date->dayOfWeekIso, $workdays, true)
            && ! isset($holidaySet[$date->toDateString()]);
    }

    /**
     * Classify every active employee for each day in the range. Existing
     * punch data, HR confirmation of alpha, and manual overrides are preserved.
     *
     * @param  array<int, string>|null  $karyawanIds
     */
    public function reconcileRange(Carbon $from, Carbon $to, ?array $karyawanIds = null): int
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $holidaySet = $this->holidaySet($from, $to);
        $lateAfter = config('attendance.late_after', '07:45');

        $karyawans = Karyawan::query()
            ->where('aktif', true)
            ->when($karyawanIds !== null, fn ($q) => $q->whereIn('id_karyawan', $karyawanIds))
            ->orderBy('id_karyawan')
            ->get();

        if ($karyawans->isEmpty()) {
            return 0;
        }

        $employeeIds = $karyawans->pluck('id_karyawan')->all();
        $approvedIzin = $this->approvedIzinByEmployeeDate($employeeIds, $from, $to);
        $punchMap = $this->punchesByEmployeeDate($employeeIds, $from, $to);

        // Preload the range once instead of one query per employee per day.
        $existingMap = Attendance::query()
            ->whereIn('karyawan_id_karyawan', $employeeIds)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->keyBy(fn (Attendance $a) => $a->karyawan_id_karyawan.'|'.$a->date->toDateString());

        $processed = 0;

        foreach ($karyawans as $karyawan) {
            for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
                if ($karyawan->tanggal_masuk && $date->lt(Carbon::parse($karyawan->tanggal_masuk)->startOfDay())) {
                    continue;
                }
                if ($karyawan->tanggal_keluar && $date->gt(Carbon::parse($karyawan->tanggal_keluar)->endOfDay())) {
                    continue;
                }

                $dateKey = $date->toDateString();
                $mapKey = $karyawan->id_karyawan.'|'.$dateKey;
                $existing = $existingMap->get($mapKey);

                $workday = $this->isWorkday($date, $holidaySet);
                $punch = $punchMap[$karyawan->id_karyawan.'|'.$dateKey] ?? null;

                if (! $workday && ! $punch && ! ($existing && ($existing->clock_in || $existing->clock_out))) {
                    continue;
                }

                $izin = $approvedIzin[$karyawan->id_karyawan.'|'.$dateKey] ?? null;
                [$status, $lateMinutes, $clockIn] = $this->classify(
                    $existing,
                    $izin,
                    $lateAfter,
                    $punch['in'] ?? null,
                    $punch['out'] ?? null
                );

                $attributes = [
                    'status' => $existing?->manual_status ?: $status,
                    'late_minutes' => $lateMinutes,
                    'clock_in' => $clockIn ?? $existing?->clock_in,
                    'clock_out' => $punch['out'] ?? $existing?->clock_out,
                    'surat_izin_id_surat' => $izin?->id_surat,
                    'distance_m' => $punch['distance_m'] ?? $existing?->distance_m,
                    'outside_geofence' => $punch
                        ? Geofence::isOutside($punch['distance_m'])
                        : ($existing?->outside_geofence ?? false),
                    'has_missing_location' => $punch
                        ? $punch['missing_location']
                        : ($existing?->has_missing_location ?? false),
                    'has_low_accuracy' => $punch
                        ? $punch['low_accuracy']
                        : ($existing?->has_low_accuracy ?? false),
                    'punch_note' => $punch['note'] ?? $existing?->punch_note,
                ];

                // In-app/manual punches outrank fingerprint times for the day;
                // fingerprint stays the fallback source when no punch exists.
                $effectiveSource = $punch['source'] ?? null;
                if ($effectiveSource === null && $existing && ($existing->clock_in || $existing->clock_out)) {
                    $effectiveSource = 'fingerprint';
                }
                if ($effectiveSource !== null) {
                    $attributes['source'] = $effectiveSource;
                }

                // A previously confirmed alpha stays confirmed only while it
                // is still an (unexcused) alpha.
                $keepConfirmed = $status === 'alpha' && $existing?->is_confirmed;
                if (! $keepConfirmed) {
                    $attributes['is_confirmed'] = false;
                    $attributes['confirmed_by'] = null;
                    $attributes['confirmed_at'] = null;
                }

                $attendance = $existing ?: new Attendance([
                    'karyawan_id_karyawan' => $karyawan->id_karyawan,
                    'date' => $dateKey,
                ]);
                $attendance->fill($attributes);
                $attendance->save();
                $existingMap->put($mapKey, $attendance);

                $processed++;
            }
        }

        return $processed;
    }

    /**
     * Create SP candidates for employees with at least the configured number
     * of consecutive confirmed-alpha workdays. Idempotent: streaks already
     * covered by a non-cancelled SP are skipped.
     */
    public function detectSpCandidates(): int
    {
        $threshold = max(1, (int) config('attendance.sp_threshold_days', 3));

        $alphas = Attendance::query()
            ->where('status', 'alpha')
            ->where('is_confirmed', true)
            ->orderBy('karyawan_id_karyawan')
            ->orderBy('date')
            ->get();

        if ($alphas->isEmpty()) {
            return 0;
        }

        // Use the true global range: alphas are ordered per employee, so
        // first()/last() would otherwise depend on employee ordering.
        $from = $alphas->min(fn (Attendance $a) => $a->date->toDateString());
        $to = $alphas->max(fn (Attendance $a) => $a->date->toDateString());
        $from = Carbon::parse($from)->subDay();
        $to = Carbon::parse($to)->addDay();
        $holidaySet = $this->holidaySet($from, $to);

        $created = 0;

        foreach ($alphas->groupBy('karyawan_id_karyawan') as $karyawanId => $rows) {
            $streaks = $this->consecutiveStreaks($rows, $holidaySet);

            foreach ($streaks as $streak) {
                if (count($streak) < $threshold) {
                    continue;
                }

                $trigger = array_slice($streak, 0, $threshold);
                $start = $trigger[0]->date->toDateString();
                $end = $trigger[$threshold - 1]->date->toDateString();

                // Any existing SP covering the range blocks re-creation —
                // including cancelled ones, otherwise an HR cancellation is
                // silently undone on the next reconciliation run.
                $alreadyCovered = SuratPeringatan::query()
                    ->where('karyawan_id_karyawan', $karyawanId)
                    ->where('trigger_start', '<=', $end)
                    ->where('trigger_end', '>=', $start)
                    ->exists();

                if ($alreadyCovered) {
                    continue;
                }

                $level = min(3, SuratPeringatan::query()
                    ->where('karyawan_id_karyawan', $karyawanId)
                    ->where('status', '!=', SuratPeringatan::STATUS_DIBATALKAN)
                    ->count() + 1);

                $firstConfirmed = collect($trigger)->first(fn (Attendance $a) => $a->confirmed_by);

                SuratPeringatan::create([
                    'karyawan_id_karyawan' => $karyawanId,
                    'level' => $level,
                    'status' => SuratPeringatan::STATUS_KANDIDAT,
                    'trigger_start' => $start,
                    'trigger_end' => $end,
                    'attendance_ids' => collect($trigger)->pluck('id')->values()->all(),
                    'confirmed_by' => $firstConfirmed?->confirmed_by,
                    'confirmed_at' => $firstConfirmed?->confirmed_at,
                ]);

                $created++;
            }
        }

        return $created;
    }

    /**
     * Cancel pending candidates whose evidence is no longer confirmed alpha
     * (e.g. HRD approved an izin after the candidate was created). Only
     * candidates are pruned; forwarded/issued SPs are left for HRD/Legal.
     */
    public function pruneInvalidCandidates(): int
    {
        $pruned = 0;

        $candidates = SuratPeringatan::query()
            ->where('status', SuratPeringatan::STATUS_KANDIDAT)
            ->get();

        foreach ($candidates as $sp) {
            $ids = $sp->attendance_ids ?? [];

            if ($ids === []) {
                continue;
            }

            $stillValid = Attendance::query()
                ->whereIn('id', $ids)
                ->where('status', 'alpha')
                ->where('is_confirmed', true)
                ->count();

            if ($stillValid >= count($ids)) {
                continue;
            }

            $sp->update([
                'status' => SuratPeringatan::STATUS_DIBATALKAN,
                'catatan' => 'Dibatalkan otomatis: bukti alpha sudah tidak valid (mis. izin disetujui).',
            ]);
            $pruned++;
        }

        return $pruned;
    }

    /**
     * @param  Collection<int, Attendance>  $rows  confirmed alphas of one employee, date-ordered
     * @param  array<string, true>  $holidaySet
     * @return array<int, array<int, Attendance>>
     */
    private function consecutiveStreaks(Collection $rows, array $holidaySet): array
    {
        $streaks = [];
        $current = [];

        foreach ($rows as $row) {
            if ($current !== []) {
                $prevDate = $current[count($current) - 1]->date->copy();
                $broken = false;
                for ($d = $prevDate->addDay(); $d->lt($row->date); $d->addDay()) {
                    if ($this->isWorkday($d, $holidaySet)) {
                        $broken = true;
                        break;
                    }
                }
                if ($broken) {
                    $streaks[] = $current;
                    $current = [];
                }
            }
            $current[] = $row;
        }

        if ($current !== []) {
            $streaks[] = $current;
        }

        return $streaks;
    }

    /**
     * Approved leave covering each (employee, date) in range.
     *
     * @param  array<int, string>  $karyawanIds
     * @return array<string, SuratIzin>
     */
    private function approvedIzinByEmployeeDate(array $karyawanIds, Carbon $from, Carbon $to): array
    {
        $rows = SuratIzin::query()
            ->whereIn('karyawan_id_karyawan', $karyawanIds)
            ->where('status', 'Disetujui')
            ->whereNotNull('tanggal_mulai')
            ->whereNotNull('tanggal_selesai')
            ->whereDate('tanggal_mulai', '<=', $to->toDateString())
            ->whereDate('tanggal_selesai', '>=', $from->toDateString())
            ->get();

        $map = [];
        foreach ($rows as $izin) {
            $start = Carbon::parse($izin->tanggal_mulai)->max($from);
            $end = Carbon::parse($izin->tanggal_selesai)->min($to);
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $map[$izin->karyawan_id_karyawan.'|'.$d->toDateString()] = $izin;
            }
        }

        return $map;
    }

    /**
     * Aggregate in-app/manual punches per employee/day: earliest in, latest
     * out. A day containing any manual_hr punch counts as manual.
     *
     * @param  array<int, string>  $karyawanIds
     * @return array<string, array{in: ?string, out: ?string, source: string, distance_m: ?int, missing_location: bool, low_accuracy: bool, note: ?string}>
     */
    private function punchesByEmployeeDate(array $karyawanIds, Carbon $from, Carbon $to): array
    {
        $maxAccuracy = (int) config('attendance.location.max_accuracy_m', 100);
        $rows = AttendancePunch::query()
            ->whereIn('karyawan_id_karyawan', $karyawanIds)
            ->whereBetween('occurred_at', [
                $from->copy()->startOfDay()->toDateTimeString(),
                $to->copy()->endOfDay()->toDateTimeString(),
            ])
            ->orderBy('occurred_at')
            ->get();

        $map = [];
        foreach ($rows as $punch) {
            $key = $punch->karyawan_id_karyawan.'|'.$punch->occurred_at->toDateString();
            $map[$key] ??= ['in' => null, 'out' => null, 'source' => 'web', 'distance_m' => null, 'missing_location' => false, 'low_accuracy' => false, 'note' => null];

            $time = $punch->occurred_at->format('H:i:s');
            if ($punch->type === AttendancePunch::TYPE_IN
                && ($map[$key]['in'] === null || $time < $map[$key]['in'])) {
                $map[$key]['in'] = $time;
            }
            if ($punch->type === AttendancePunch::TYPE_OUT
                && ($map[$key]['out'] === null || $time > $map[$key]['out'])) {
                $map[$key]['out'] = $time;
            }

            if ($punch->source === AttendancePunch::SOURCE_MANUAL_HR) {
                $map[$key]['source'] = AttendancePunch::SOURCE_MANUAL_HR;
                if ($punch->note) {
                    $map[$key]['note'] = $punch->note;
                }
            }
            if ($punch->distance_m !== null) {
                $map[$key]['distance_m'] = max($map[$key]['distance_m'] ?? 0, $punch->distance_m);
            }

            // Transparency flags apply to web punches only; manual HR entries
            // legitimately carry no device coordinates.
            if ($punch->source === AttendancePunch::SOURCE_WEB) {
                if ($punch->latitude === null || $punch->longitude === null) {
                    $map[$key]['missing_location'] = true;
                }
                if ($punch->accuracy_m !== null && $punch->accuracy_m > $maxAccuracy) {
                    $map[$key]['low_accuracy'] = true;
                }
            }
        }

        return $map;
    }

    /**
     * @return array{0: string, 1: ?int, 2: ?string} [status, lateMinutes, effectiveClockIn]
     */
    private function classify(?Attendance $existing, ?SuratIzin $izin, string $lateAfter, ?string $punchIn = null, ?string $punchOut = null): array
    {
        $clockIn = $punchIn ?? $existing?->clock_in;

        $fromPunch = function (?string $in) use ($lateAfter): array {
            if (! $in) {
                return ['alpha', null];
            }
            $lateAt = Carbon::createFromFormat('H:i', $lateAfter);
            $inAt = null;
            foreach (['H:i:s', 'H:i'] as $format) {
                try {
                    $inAt = Carbon::createFromFormat($format, $format === 'H:i' ? substr($in, 0, 5) : $in);
                    break;
                } catch (\Throwable) {
                    $inAt = null;
                }
            }
            $minutes = $inAt && $inAt->gt($lateAt)
                ? (int) $lateAt->diffInMinutes($inAt)
                : 0;

            return [$minutes > 0 ? 'terlambat' : 'hadir', $minutes > 0 ? $minutes : null];
        };

        if ($izin) {
            $jenis = $izin->jenis_izin ?? '';
            $kategori = $izin->kategori_pengajuan ?? '';

            if ($jenis === 'Lupa Absen') {
                $effectiveIn = $clockIn ?: ($izin->jam_pengajuan ? substr((string) $izin->jam_pengajuan, 0, 8) : null);

                return ['hadir', null, $effectiveIn];
            }

            if ($jenis === 'Datang Terlambat') {
                if ($clockIn) {
                    [$status, $minutes] = $fromPunch($clockIn);

                    return [$status, $minutes, $clockIn];
                }

                return ['terlambat', null, $izin->jam_pengajuan ? substr((string) $izin->jam_pengajuan, 0, 8) : null];
            }

            if ($jenis === 'Pulang Lebih Awal') {
                return $clockIn ? ['hadir', null, $clockIn] : ['izin', null, null];
            }

            if ($jenis === 'Sakit') {
                return ['sakit', null, $clockIn];
            }
            if ($kategori === 'Cuti') {
                return ['cuti', null, $clockIn];
            }
            if ($kategori === 'Dinas Luar') {
                return ['dinas', null, $clockIn];
            }

            return ['izin', null, $clockIn];
        }

        [$status, $minutes] = $fromPunch($clockIn);

        return [$status, $minutes, $clockIn];
    }
}
