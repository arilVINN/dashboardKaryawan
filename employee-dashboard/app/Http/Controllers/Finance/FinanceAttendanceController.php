<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Hrd\HrdAttendanceController;
use App\Queries\HrdAttendanceQuery;
use App\Services\AttendanceReconciler;
use Illuminate\Http\Request;

/**
 * Read-only attendance monitoring for Kepala Divisi Finance (payroll recap).
 * Reuses the HRD pages; the shared view's canManage flag keeps it view-only.
 */
class FinanceAttendanceController extends Controller
{
    public function index(Request $request, HrdAttendanceQuery $query)
    {
        return app(HrdAttendanceController::class)
            ->index($request, $query)
            ->with([
                'dashboardUrl' => route('kadiv.dashboard'),
                'breadcrumbParentText' => 'Dashboard',
                'breadcrumbParentUrl' => route('kadiv.dashboard'),
                'attendanceIndexRoute' => route('kadiv.keuangan.kehadiran'),
                'rekapRoute' => route('kadiv.keuangan.rekapKehadiran'),
                'sidebarView' => 'component_kadiv.sidebar',
                // Finance has no SP queue: hide the SP card entirely.
                'showSpCard' => false,
            ]);
    }

    public function rekap(Request $request, AttendanceReconciler $reconciler)
    {
        return app(HrdAttendanceController::class)
            ->rekap($request, $reconciler)
            ->with([
                'dashboardUrl' => route('kadiv.dashboard'),
                'breadcrumbParentText' => 'Dashboard',
                'breadcrumbParentUrl' => route('kadiv.dashboard'),
                'attendanceIndexRoute' => route('kadiv.keuangan.kehadiran'),
                'rekapRoute' => route('kadiv.keuangan.rekapKehadiran'),
                'sidebarView' => 'component_kadiv.sidebar',
            ]);
    }
}
