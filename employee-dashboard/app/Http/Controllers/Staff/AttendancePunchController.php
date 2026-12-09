<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AttendancePunch;
use App\Services\AttendanceReconciler;
use App\Support\Geofence;
use Illuminate\Http\Request;

class AttendancePunchController extends Controller
{
    public function checkIn(Request $request, AttendanceReconciler $reconciler)
    {
        return $this->record($request, AttendancePunch::TYPE_IN, $reconciler);
    }

    public function checkOut(Request $request, AttendanceReconciler $reconciler)
    {
        return $this->record($request, AttendancePunch::TYPE_OUT, $reconciler);
    }

    private function record(Request $request, string $type, AttendanceReconciler $reconciler)
    {
        $karyawan = auth()->user()?->karyawan;
        abort_unless($karyawan, 403, 'Akun tidak terhubung ke karyawan.');

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['required', 'integer', 'min:0'],
        ], [
            'latitude.required' => 'Lokasi wajib untuk absen. Aktifkan lokasi perangkat lalu coba lagi.',
            'longitude.required' => 'Lokasi wajib untuk absen. Aktifkan lokasi perangkat lalu coba lagi.',
            'accuracy_m.required' => 'Lokasi wajib untuk absen. Aktifkan lokasi perangkat lalu coba lagi.',
        ]);

        $todayPunches = AttendancePunch::query()
            ->where('karyawan_id_karyawan', $karyawan->id_karyawan)
            ->whereDate('occurred_at', now()->toDateString())
            ->orderBy('occurred_at')
            ->get();

        $hasIn = $todayPunches->contains('type', AttendancePunch::TYPE_IN);
        $hasOut = $todayPunches->contains('type', AttendancePunch::TYPE_OUT);

        if ($type === AttendancePunch::TYPE_IN && $hasIn) {
            return back()->with('error', 'Anda sudah check-in hari ini.');
        }
        if ($type === AttendancePunch::TYPE_OUT && ! $hasIn) {
            return back()->with('error', 'Check-in terlebih dahulu sebelum check-out.');
        }
        if ($type === AttendancePunch::TYPE_OUT && $hasOut) {
            return back()->with('error', 'Anda sudah check-out hari ini.');
        }

        $latitude = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $longitude = isset($validated['longitude']) ? (float) $validated['longitude'] : null;

        AttendancePunch::create([
            'karyawan_id_karyawan' => $karyawan->id_karyawan,
            'type' => $type,
            'occurred_at' => now(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy_m' => $validated['accuracy_m'],
            'distance_m' => Geofence::distanceMeters($latitude, $longitude),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? substr($request->userAgent(), 0, 500) : null,
            'source' => AttendancePunch::SOURCE_WEB,
            'recorded_by' => auth()->id(),
        ]);

        $reconciler->reconcileRange(now()->startOfDay(), now()->endOfDay(), [$karyawan->id_karyawan]);

        return back()->with('success', $type === AttendancePunch::TYPE_IN
            ? 'Berhasil check-in pukul '.now()->format('H:i').'.'
            : 'Berhasil check-out pukul '.now()->format('H:i').'.');
    }
}
