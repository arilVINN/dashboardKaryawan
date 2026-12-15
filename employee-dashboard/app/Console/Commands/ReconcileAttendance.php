<?php

namespace App\Console\Commands;

use App\Services\AttendanceReconciler;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ReconcileAttendance extends Command
{
    protected $signature = 'attendance:reconcile
                            {--days=7 : Jumlah hari ke belakang yang direkonsiliasi}
                            {--from= : Tanggal mulai (YYYY-MM-DD), mengabaikan --days}
                            {--to= : Tanggal akhir (YYYY-MM-DD, default hari ini)}';

    protected $description = 'Rekonsiliasi data fingerprint, surat izin yang disetujui, dan hari libur menjadi status kehadiran harian; lalu deteksi kandidat SP';

    public function handle(AttendanceReconciler $reconciler): int
    {
        $to = $this->option('to') ? Carbon::parse($this->option('to'))->endOfDay() : now()->endOfDay();
        $from = $this->option('from')
            ? Carbon::parse($this->option('from'))->startOfDay()
            : $to->copy()->subDays(max(0, (int) $this->option('days')))->startOfDay();

        $processed = $reconciler->reconcileRange($from, $to);
        $adjusted = $reconciler->invalidateStaleSuratPeringatan();
        $candidates = $reconciler->detectSpCandidates();

        $this->info("attendance:reconcile {$from->toDateString()} s/d {$to->toDateString()}: {$processed} data diproses, {$candidates} kandidat SP baru, {$adjusted} SP disesuaikan otomatis.");

        return self::SUCCESS;
    }
}
