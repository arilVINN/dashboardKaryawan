<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceRecapController extends Controller
{
    public function index(Request $request)
    {
        $karyawan = auth()->user()?->karyawan;
        abort_unless($karyawan, 403, 'Akun tidak terhubung ke karyawan.');

        $monthStart = now()->startOfMonth();
        $rawMonth = $request->query('month');
        if (is_string($rawMonth) && $rawMonth !== '') {
            try {
                $monthStart = Carbon::createFromFormat('Y-m', $rawMonth)->startOfMonth();
            } catch (\Throwable) {
                $monthStart = now()->startOfMonth();
            }
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        // whereDate keeps the last day of the month included regardless of the
        // stored time component (a plain between() drops e.g. 31 Dec).
        $attendances = Attendance::query()
            ->with('suratIzin')
            ->where('karyawan_id_karyawan', $karyawan->id_karyawan)
            ->whereDate('date', '>=', $monthStart->toDateString())
            ->whereDate('date', '<=', $monthEnd->toDateString())
            ->orderByDesc('date')
            ->paginate(31);

        $counts = Attendance::query()
            ->where('karyawan_id_karyawan', $karyawan->id_karyawan)
            ->whereDate('date', '>=', $monthStart->toDateString())
            ->whereDate('date', '<=', $monthEnd->toDateString())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        return view('staff.kehadiran', [
            'attendances' => $attendances,
            'counts' => $counts,
            'monthStart' => $monthStart,
            'sourceLabels' => ['web' => 'Web', 'fingerprint' => 'Fingerprint', 'manual_hr' => 'Manual HRD'],
        ]);
    }
}
