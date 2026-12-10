<?php

namespace App\Queries;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HrdAttendanceQuery
{
    /**
     * Attendance list for HR, newest dates first. All filters come from the
     * HR page query string; blank values are ignored.
     */
    public function apply(array $filters): Builder
    {
        $query = Attendance::query()
            ->with(['karyawan.divisi', 'suratIzin'])
            ->orderByDesc('date')
            ->orderBy('karyawan_id_karyawan');

        if ($this->hasFilter($filters['from'] ?? null)) {
            $query->whereDate('date', '>=', $filters['from']);
        }
        if ($this->hasFilter($filters['to'] ?? null)) {
            $query->whereDate('date', '<=', $filters['to']);
        }
        if ($this->hasFilter($filters['divisi_id'] ?? null)) {
            $query->whereHas('karyawan', fn (Builder $q) => $q->where('divisi_id_divisi', $filters['divisi_id']));
        }
        if ($this->hasFilter($filters['karyawan_id'] ?? null)) {
            $query->where('karyawan_id_karyawan', $filters['karyawan_id']);
        }
        if ($this->hasFilter($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    /**
     * Paginate by distinct day so a date group is never split across pages,
     * then load that page's rows. Returns [dayPaginator, rows].
     *
     * @return array{0: LengthAwarePaginator, 1: Collection}
     */
    public function paginateByDay(array $filters, int $daysPerPage = 5): array
    {
        $dayPaginator = $this->apply($filters)
            ->reorder()
            ->select('date')
            ->distinct()
            ->orderByDesc('date')
            ->paginate($daysPerPage)
            ->withQueryString();

        $dates = collect($dayPaginator->items())
            ->map(fn ($row) => Carbon::parse($row->date)->toDateString())
            ->all();

        $attendances = $dates === []
            ? collect()
            : $this->apply($filters)
                ->whereIn(DB::raw('DATE(date)'), $dates)
                ->orderByDesc('date')
                ->orderBy('karyawan_id_karyawan')
                ->get();

        return [$dayPaginator, $attendances];
    }

    /**
     * Per-status counts under the same filters except status itself, so the
     * summary cards stay stable while a status filter is applied.
     *
     * @return array<string, int>
     */
    public function counts(array $filters): array
    {
        unset($filters['status']);

        // reorder(): the list query's ORDER BY date must not leak into this
        // GROUP BY — PostgreSQL rejects ordering by a non-grouped column.
        return $this->apply($filters)
            ->reorder()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    private function hasFilter(mixed $value): bool
    {
        return $value !== null && trim((string) $value) !== '';
    }
}
