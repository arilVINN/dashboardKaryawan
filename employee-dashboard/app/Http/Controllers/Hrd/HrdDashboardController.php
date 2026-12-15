<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carousel;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\Pesan;
use App\Models\SuratIzin;
use App\Models\Tugas;
use App\Services\AttendanceReconciler;
use App\Services\BirthdayNotificationService;
use App\Services\ContractExpiryReminder;
use App\Services\SignatureService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class HrdDashboardController extends Controller
{
    /**
     * GET /api/hrd/dashboard
     * Metrics tingkat perusahaan (Total staff, divisi, % tugas, total pesan) & widget summary.
     */
    public function index(
        Request $request,
        BirthdayNotificationService $birthdayNotifications,
        ContractExpiryReminder $contractExpiryReminder
    ) {
        $contractReminders = $contractExpiryReminder->forHrd();

        $totalStaff = Karyawan::count();
        $totalDivisi = Divisi::count();

        $totalTugas = Tugas::count();
        $tugasSelesai = Tugas::statusEfektif(Tugas::STATUS_SUDAH_ACC)->count();
        $persentaseTugas = $totalTugas > 0 ? round(($tugasSelesai / $totalTugas) * 100, 2) : 0;

        $totalPesanPerusahaan = Pesan::count();

        $totalKaryawanAktif = Karyawan::where('aktif', true)->count();
        $totalKeluarTahunIni = Karyawan::whereNotNull('tanggal_keluar')
            ->whereYear('tanggal_keluar', now()->year)
            ->count();

        // 5 divisi terbesar (untuk widget dan JSON)
        $divisiTerbesar = Divisi::query()
            ->unit()
            ->withCount('karyawans')
            ->orderByDesc('karyawans_count')
            ->take(5)
            ->get();

        // Menghitung total karyawan nonaktif (berdasarkan kolom aktif false atau tanggal_keluar terisi)
        $totalKaryawanTidakAktif = Karyawan::where(function ($query) {
            $query->where('aktif', false)
                ->orWhereNotNull('tanggal_keluar');
        })->count();

        // JSON (API), hanya kalau diminta lewat Accept: application/json
        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Berhasil mengambil data dashboard HRD',
                'data' => [
                    'metrics' => [
                        'total_staff' => $totalStaff,
                        'total_divisi' => $totalDivisi,
                        'total_karyawan_aktif' => $totalKaryawanAktif,
                        'total_karyawan_nonaktif' => $totalKaryawanTidakAktif,
                        'tugas_keseluruhan' => $totalTugas,
                        'tugas_selesai' => $tugasSelesai,
                        'persentase_tugas_selesai' => $persentaseTugas.'%',
                        'total_pesan_perusahaan' => $totalPesanPerusahaan,
                    ],
                    'widgets' => [
                        'divisi_terbesar' => $divisiTerbesar->map(fn ($d) => [
                            'nama_divisi' => $d->nama_divisi,
                            'total_staff' => $d->karyawans_count,
                        ]),
                    ],
                    'notifikasi_kontrak' => $contractReminders,
                ],
            ]);
        }

        // Revisi = tugas "berjalan" yang submission terakhirnya diminta revisi.
        $ongoingBase = Tugas::statusEfektif(Tugas::STATUS_BERJALAN);

        $revisiTugas = (clone $ongoingBase)
            ->whereHas('latestSubmitTugas', fn ($q) => $q->where('status_review', 'revisi'))
            ->count();

        $ongoingTugas = (clone $ongoingBase)
            ->whereDoesntHave('latestSubmitTugas', fn ($q) => $q->where('status_review', 'revisi'))
            ->count();

        $pendingTugas = Tugas::statusEfektif(Tugas::STATUS_BARU)->count()
            + Tugas::statusEfektif(Tugas::STATUS_MENUNGGU_ACC)->count();

        $total = [
            'karyawan' => $totalStaff,
            'divisi' => $totalDivisi,
            'pesan' => $totalPesanPerusahaan,
        ];

        $tugasBuckets = [
            'ongoing' => $ongoingTugas,
            'pending' => $pendingTugas,
            'revisi' => $revisiTugas,
        ];

        // Halaman Blade
        $divisis = Divisi::withCount('karyawans')
            ->ordered()
            ->get();

        // Hitung total dan tugas selesai per divisi dalam satu query.
        $divisionTaskCounts = DB::table('tugas')
            ->join('karyawans', 'tugas.karyawan_id_karyawan', '=', 'karyawans.id_karyawan')
            ->selectRaw(
                'karyawans.divisi_id_divisi as divisi_id, COUNT(*) as total_tugas, SUM(CASE WHEN tugas.status = ? THEN 1 ELSE 0 END) as tugas_selesai',
                [Tugas::STATUS_SUDAH_ACC]
            )
            ->groupBy('karyawans.divisi_id_divisi')
            ->get()
            ->keyBy('divisi_id');

        $divisis->each(function (Divisi $divisi) use ($divisionTaskCounts): void {
            $counts = $divisionTaskCounts->get($divisi->id_divisi);

            $divisi->tugas_total_count = (int) ($counts->total_tugas ?? 0);
            $divisi->tugas_selesai_count = (int) ($counts->tugas_selesai ?? 0);
        });

        $user = $request->user();
        $birthdayEmployees = $birthdayNotifications->forUser($user);

        $pesan = Pesan::orderBy('tanggal_pesan', 'desc')
            ->orderBy('id_pesan', 'desc')
            ->limit(5)
            ->get();
        $notifikasi = Notifikasi::query()
            ->where('user_id_user', $user->id_user)
            ->withoutExpiredBirthdays()
            ->latest('created_at')
            ->limit(5)
            ->get();

        $carousels = Carousel::query()
            ->with(['user.karyawan', 'divisi'])
            ->latest()
            ->get();

        return view('hrd.dashboard', compact(
            'total',
            'tugasBuckets',
            'totalStaff',
            'totalDivisi',
            'persentaseTugas',
            'totalPesanPerusahaan',
            'divisis',
            'pesan',
            'divisiTerbesar',
            'totalKaryawanAktif',
            'totalKaryawanTidakAktif',
            'totalKeluarTahunIni',
            'carousels',
            'birthdayEmployees',
            'notifikasi',
            'contractReminders'
        ));
    }

    public function suratIzinPage()
    {
        $suratIzin = SuratIzin::with('karyawan.user.role')
            ->where(function ($query) {
                $query->where('tahap', 'hrd')
                    ->orWhere(function ($query) {
                        $query->where('tahap', 'selesai')
                            ->whereNull('kadiv_rejected_at');
                    });
            })
            ->latest()
            ->paginate(5);

        $hrdEmployee = auth()->user()?->karyawan;
        $canManageSignature = auth()->user()?->hasRole('hrd') && $hrdEmployee;
        $canDecide = auth()->user()?->hasRole('hrd') || auth()->user()?->hasRole('superadmin');
        $signatureAvailable = $canManageSignature
            && app(SignatureService::class)->pathFor($hrdEmployee) !== null;

        return view('hrd.suratIzin', compact(
            'suratIzin',
            'hrdEmployee',
            'canManageSignature',
            'canDecide',
            'signatureAvailable'
        ));
    }

    public function approveSuratIzin(SuratIzin $suratIzin)
    {
        return $this->processSuratIzinDecision($suratIzin, 'Disetujui');
    }

    public function rejectSuratIzin(SuratIzin $suratIzin)
    {
        return $this->processSuratIzinDecision($suratIzin, 'Ditolak');
    }

    private function processSuratIzinDecision(SuratIzin $suratIzin, string $status)
    {
        abort_unless(
            $suratIzin->status === 'Pending' && $suratIzin->tahap === 'hrd',
            409,
            'Surat izin belum disetujui Kepala Divisi atau sudah diproses.'
        );

        $hrdEmployee = auth()->user()?->karyawan;
        $hrdSignaturePath = null;

        if ($status === 'Disetujui' && $hrdEmployee) {
            $hrdSignaturePath = app(SignatureService::class)
                ->snapshot($hrdEmployee, 'hrd-'.$suratIzin->id_surat);
        }

        try {
            $outcome = DB::transaction(function () use ($suratIzin, $status, $hrdSignaturePath): string {
                $fresh = SuratIzin::query()
                    ->whereKey($suratIzin->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $fresh || $fresh->status !== 'Pending' || $fresh->tahap !== 'hrd') {
                    return 'stale';
                }

                // Serialize final decisions per employee so two overlapping
                // requests cannot both become Disetujui.
                Karyawan::query()
                    ->whereKey($fresh->karyawan_id_karyawan)
                    ->lockForUpdate()
                    ->first();

                if ($status === 'Disetujui' && $fresh->tanggal_mulai && $fresh->tanggal_selesai) {
                    $overlap = SuratIzin::query()
                        ->where('karyawan_id_karyawan', $fresh->karyawan_id_karyawan)
                        ->whereKeyNot($fresh->getKey())
                        ->where('status', 'Disetujui')
                        ->whereDate('tanggal_mulai', '<=', $fresh->tanggal_selesai->toDateString())
                        ->whereDate('tanggal_selesai', '>=', $fresh->tanggal_mulai->toDateString())
                        ->exists();

                    if ($overlap) {
                        return 'overlap';
                    }
                }

                $update = [
                    'status' => $status,
                    'tahap' => 'selesai',
                    'hrd_id_user' => auth()->id(),
                ];

                if ($status === 'Disetujui') {
                    $update['hrd_approved_at'] = now();
                    $update['hrd_signature_path'] = $hrdSignaturePath;
                } else {
                    $update['hrd_rejected_at'] = now();
                }

                $fresh->update($update);

                // Keep the attendance ledger in the same transaction as the
                // final decision: an approval that cannot be applied must not
                // leave Surat Izin approved while attendance still says alpha.
                if ($status === 'Disetujui' && $fresh->tanggal_mulai && $fresh->tanggal_selesai) {
                    $reconciler = app(AttendanceReconciler::class);
                    $reconciler->reconcileRange(
                        Carbon::parse($fresh->tanggal_mulai),
                        Carbon::parse($fresh->tanggal_selesai),
                        [$fresh->karyawan_id_karyawan]
                    );
                    $reconciler->invalidateStaleSuratPeringatan();
                }

                return 'ok';
            });
        } catch (\Throwable $e) {
            if ($hrdSignaturePath) {
                Storage::disk('private')->delete($hrdSignaturePath);
            }

            report($e);
            Log::error('Gagal memproses keputusan surat izin', [
                'surat_izin' => $suratIzin->id_surat,
                'status' => $status,
                'actor' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal memproses surat izin. Silakan coba lagi.');
        }

        if ($outcome === 'stale') {
            if ($hrdSignaturePath) {
                Storage::disk('private')->delete($hrdSignaturePath);
            }

            abort(409, 'Surat izin sudah diproses.');
        }

        if ($outcome === 'overlap') {
            if ($hrdSignaturePath) {
                Storage::disk('private')->delete($hrdSignaturePath);
            }

            return back()->with('error', 'Tidak dapat disetujui: sudah ada surat izin lain yang disetujui pada tanggal yang sama/beririsan.');
        }

        $suratIzin->refresh();

        $this->safeNotifySuratIzinRequester($suratIzin, $status);
        $this->safeAuditSuratIzin($suratIzin, $status);

        return back()->with(
            'success',
            $status === 'Disetujui'
                ? 'Surat izin berhasil disetujui.'
                : 'Surat izin berhasil ditolak.'
        );
    }

    private function safeNotifySuratIzinRequester(SuratIzin $suratIzin, string $status): void
    {
        try {
            $this->notifySuratIzinRequester($suratIzin, $status);
        } catch (\Throwable $e) {
            report($e);
            Log::warning('Notifikasi keputusan surat izin gagal dikirim', [
                'surat_izin' => $suratIzin->id_surat,
                'status' => $status,
                'actor' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function safeAuditSuratIzin(SuratIzin $suratIzin, string $status): void
    {
        try {
            $suratIzin->loadMissing('karyawan.user');

            AuditLog::catat(
                auth()->id(),
                $status === 'Disetujui' ? 'approve_surat_izin' : 'reject_surat_izin',
                'surat_izin',
                (string) $suratIzin->id_surat,
                [
                    'karyawan_id' => $suratIzin->karyawan_id_karyawan,
                    'nama' => $suratIzin->karyawan?->nama,
                    'jenis_izin' => $suratIzin->jenis_izin,
                    'status' => $status,
                ]
            );
        } catch (\Throwable $e) {
            report($e);
            Log::warning('Audit keputusan surat izin gagal dicatat', [
                'surat_izin' => $suratIzin->id_surat,
                'status' => $status,
                'actor' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    // untuk histori izin karyawan
    public function getHistoriKaryawan($id)
    {
        // Mengambil data karyawan beserta surat izins, diurutkan dari yang terbaru
        $karyawan = Karyawan::with(['suratIzins' => function ($query) {
            $query->latest();
        }])->where('id_karyawan', $id)->first();

        if (! $karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $karyawan,
        ]);
    }

    public function analitikKaryawan()
    {
        $totalDivisi = Divisi::count();
        $totalKaryawanAktif = Karyawan::where('aktif', true)->count();

        $totalKaryawanTidakAktif = Karyawan::where(function ($query) {
            $query->where('aktif', false)
                ->orWhereNotNull('tanggal_keluar');
        })->count();

        // Mengambil data divisi beserta relasi karyawannya yang aktif
        $divisiList = Divisi::query()
            ->ordered()
            ->with(['karyawans' => function ($q) {
                $q->where('aktif', true);
            }])
            ->get();

        $gender = Karyawan::where('aktif', true)
            ->selectRaw('jenis_kelamin, COUNT(*) as jumlah')
            ->groupBy('jenis_kelamin')
            ->pluck('jumlah', 'jenis_kelamin');

        // Normalize the legacy SMA/SMK label to SMK for the analytics breakdown.
        $pendidikan = Karyawan::where('aktif', true)
            ->whereNotNull('pendidikan')
            ->whereRaw("TRIM(pendidikan) != ''")
            ->selectRaw("
                CASE
                    WHEN UPPER(TRIM(pendidikan)) IN ('SMK', 'SMA/SMK') THEN 'SMK'
                    WHEN UPPER(TRIM(pendidikan)) IN ('D3', 'S1', 'S2', 'S3') THEN UPPER(TRIM(pendidikan))
                    ELSE TRIM(pendidikan)
                END as jenjang,
                COUNT(*) as jumlah
            ")
            ->groupBy('jenjang')
            ->pluck('jumlah', 'jenjang');

        // "Staff" is a position, not a job level.
        $jobLevel = Karyawan::where('aktif', true)
            ->whereRaw("UPPER(TRIM(COALESCE(job_level, ''))) IN ('MAGANG', 'JUNIOR', 'SENIOR', 'MANAGER')")
            ->selectRaw("
                CASE UPPER(TRIM(job_level))
                    WHEN 'MAGANG' THEN 'Magang'
                    WHEN 'JUNIOR' THEN 'Junior'
                    WHEN 'SENIOR' THEN 'Senior'
                    WHEN 'MANAGER' THEN 'Manager'
                END as level_pekerjaan,
                COUNT(*) as jumlah
            ")
            ->groupBy('level_pekerjaan')
            ->pluck('jumlah', 'level_pekerjaan');

        // End dates and legacy status values both identify contract employees.
        $statusKaryawan = Karyawan::where('aktif', true)
            ->selectRaw("
                CASE 
                    WHEN tanggal_akhir_kontrak IS NOT NULL THEN 'Kontrak'
                    ELSE 'Tetap'
                END as status_hitung,
                COUNT(*) as jumlah
            ")
            ->groupBy('status_hitung')
            ->pluck('jumlah', 'status_hitung');

        return view('hrd.analitikKaryawan', compact(
            'totalDivisi',
            'totalKaryawanAktif',
            'totalKaryawanTidakAktif',
            'gender',
            'pendidikan',
            'jobLevel',
            'statusKaryawan',
            'divisiList'
        ));
    }

    public function turnoverKaryawan()
    {
        $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $turnoverRaw = Karyawan::whereNotNull('tanggal_keluar')
            ->where('tanggal_keluar', '>=', now()->subMonths(11)->startOfMonth())
            ->select('tanggal_keluar')
            ->get()
            ->reduce(function (array $carry, $karyawan) {
                $key = Carbon::parse($karyawan->tanggal_keluar)->format('Y-m');
                $carry[$key] = ($carry[$key] ?? 0) + 1;

                return $carry;
            }, []);

        $turnoverLabel = [];
        $turnoverData = [];
        for ($i = 11; $i >= 0; $i--) {
            $bulan = now()->subMonths($i);
            $key = $bulan->format('Y-m');
            // Diperbaiki agar tidak terpotong
            $turnoverLabel[] = $namaBulan[$bulan->month - 1].' '.$bulan->format('y');
            $turnoverData[] = $turnoverRaw[$key] ?? 0;
        }

        $totalKeluarTahunIni = Karyawan::whereNotNull('tanggal_keluar')
            ->whereYear('tanggal_keluar', now()->year)
            ->count();

        $totalKaryawanAktif = Karyawan::where('aktif', true)->count();

        // Diperbaiki dari query 'tidak aktif' yang salah menjadi query nonaktif yang benar
        $totalKaryawanTidakAktif = Karyawan::where(function ($query) {
            $query->where('aktif', false)
                ->orWhereNotNull('tanggal_keluar');
        })->count();

        $daftarKeluar = Karyawan::whereNotNull('tanggal_keluar')
            ->with('divisi:id_divisi,nama_divisi')
            ->orderByDesc('tanggal_keluar')
            ->limit(20)
            ->get();

        return view('hrd.turnoverKaryawan', compact(
            'turnoverLabel',
            'turnoverData',
            'totalKeluarTahunIni',
            'totalKaryawanAktif',
            'totalKaryawanTidakAktif',
            'daftarKeluar'
        ));
    }

    /**
     * Kirim hasil keputusan surat izin ke pemohon agar tampil di pusat notifikasi.
     */
    private function notifySuratIzinRequester(SuratIzin $suratIzin, string $status): void
    {
        $penerima = $suratIzin->karyawan?->user;

        if (! $penerima) {
            return;
        }

        $disetujui = $status === 'Disetujui';
        $judul = $suratIzin->judul_surat ?: ($suratIzin->jenis_izin ?: 'Surat Izin');
        $actor = auth()->user()?->karyawan?->nama ?? auth()->user()?->username ?? 'HRD';

        $pesan = 'Surat izin "'.$judul.'" '.($disetujui ? 'disetujui' : 'ditolak').' oleh '.$actor.'.';

        Notifikasi::create([
            'id_notifikasi' => Notifikasi::generateId(),
            'judul_notifikasi' => $disetujui ? 'Surat Izin Disetujui' : 'Surat Izin Ditolak',
            'isi_notif' => $pesan,
            'related_type' => Notifikasi::RELATED_SURAT_IZIN,
            'related_id' => $suratIzin->id_surat,
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $penerima->id_user,
        ]);
    }
}
