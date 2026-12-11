<?php

namespace App\Http\Controllers\Finance;

use App\Actions\NotifyFinanceUsers;
use App\Exceptions\PermintaanSudahDiprosesException;
use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\KeuanganAldiv;
use App\Models\KLabaRugi;
use App\Models\KPengeluaran;
use App\Models\KPermintDana;
use App\Models\Notifikasi;
use App\Services\Finance\PermintaanDanaService;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Manajemen Permintaan Dana:
 *   - Kadiv Finance: lihat semua pengajuan, approve / reject, dan cairkan.
 *   - Kadiv divisi lain: ajukan dana dan lihat riwayat divisinya.
 */
class PermintaanDanaController extends Controller
{
    // ═══════════════════════════════════════════════════════════════════════════
    // BAGIAN FINANCE — Melihat semua pengajuan & approval
    // ═══════════════════════════════════════════════════════════════════════════

    public function manajemenDana(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', 'in:permintaan,laporan'],
            'status' => ['nullable', 'string', 'max:30'],
            'periode' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'divisi_id' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/'],
        ]);

        $tab = ($filters['tab'] ?? '') === 'laporan' ? 'laporan' : 'permintaan';
        $status = $filters['status'] ?? '';
        $periode = $filters['periode'] ?? now()->format('Y-m');
        $divisiId = $filters['divisi_id'] ?? null;

        $permintaanQuery = KPermintDana::with('divisi', 'diajukanOleh.karyawan')->latest();
        if ($tab === 'permintaan') {
            if ($status !== '') {
                $permintaanQuery->where('status', $status);
            }
            if ($divisiId) {
                $permintaanQuery->where('divisi_id_divisi', $divisiId);
            }
        }

        $laporanQuery = KLabaRugi::with('divisi', 'pengirim.karyawan')
            ->where('periode', $periode)
            ->latest();
        if ($tab === 'laporan') {
            if ($status !== '') {
                $laporanQuery->where('status_verifikasi', $status);
            }
            if ($divisiId) {
                $laporanQuery->where('divisi_id_divisi', $divisiId);
            }
        }

        $permintaan = $permintaanQuery->paginate(15)->withQueryString();
        $laporan = $laporanQuery->paginate(15)->withQueryString();
        $divisiList = Divisi::where('kode_divisi', '!=', 'FIN')
            ->where('status_aktif', 'Aktif')
            ->get();
        $jumlahMenungguPermintaan = KPermintDana::where('status', KPermintDana::STATUS_MENUNGGU)->count();
        $jumlahMenungguLaporan = KLabaRugi::where('status_verifikasi', KLabaRugi::STATUS_MENUNGGU)->count();

        return view('finance.manajemenDana.index', compact(
            'tab',
            'status',
            'periode',
            'divisiId',
            'permintaan',
            'laporan',
            'divisiList',
            'jumlahMenungguPermintaan',
            'jumlahMenungguLaporan',
        ));
    }

    /**
     * Daftar semua permintaan dana (Finance view).
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:30'],
            'divisi_id' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/'],
        ]);

        $status = $filters['status'] ?? '';
        $divisiId = $filters['divisi_id'] ?? null;

        $query = KPermintDana::with('divisi', 'pemohon.karyawan')
            ->latest();

        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        if ($divisiId) {
            $query->where('divisi_id_divisi', $divisiId);
        }

        $permintaan = $query->paginate(15);
        $jumlahMenunggu = KPermintDana::where('status', KPermintDana::STATUS_MENUNGGU)->count();
        $divisiList = Divisi::query()->unitNonFinance()->where('status_aktif', 'Aktif')->get();

        return view('finance.permintaan.index', compact('permintaan', 'status', 'divisiId', 'divisiList', 'jumlahMenunggu'));
    }

    /**
     * Detail satu permintaan dana (Finance view).
     */
    public function show(string $id): View
    {
        $permintaan = KPermintDana::with('divisi', 'pemohon.karyawan', 'disetujuiOleh.karyawan', 'pengeluaran')
            ->findOrFail($id);

        $periode = now()->format('Y-m');
        [$tahun, $bln] = explode('-', $periode);
        $divisiId = $permintaan->divisi_id_divisi;

        $totalAlokasi = KeuanganAldiv::where('divisi_id_divisi', $divisiId)
            ->where('periode', $periode)
            ->sum('nominal_alokasi');

        $totalTerpakai = KPengeluaran::where('divisi_id_divisi', $divisiId)
            ->whereYear('tanggal_cair', $tahun)
            ->whereMonth('tanggal_cair', $bln)
            ->sum('nominal');

        $sisaPagu = $totalAlokasi - $totalTerpakai;

        return view('finance.permintaan.show', compact('permintaan', 'totalAlokasi', 'totalTerpakai', 'sisaPagu'));
    }

    /**
     * Setujui permintaan dana.
     */
    public function approve(Request $request, string $id): RedirectResponse
    {
        // Authorization must run before validation: a user who may not approve
        // this request should get the policy response, not a file-upload error.
        $permintaan = KPermintDana::findOrFail($id);
        Gate::forUser($request->user())->authorize('approve', $permintaan);

        $request->validate([
            'bukti_acc' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'catatan_finance' => [
                'nullable',
                'string',
                'max:500',
                'not_regex:/<\s*(script|iframe|object|embed)|javascript\s*:|on\w+\s*=|&#(?:x0*3c|60);?/i',
            ],
        ], [
            'bukti_acc.required' => 'Bukti persetujuan / transfer wajib diunggah.',
            'bukti_acc.mimes' => 'Format bukti harus PDF, JPG, JPEG, PNG, atau WEBP.',
            'bukti_acc.max' => 'Ukuran file bukti maksimal 5MB.',
        ]);

        $buktiPath = $request->file('bukti_acc')->store('keuangan/bukti-acc', 'private');

        try {
            app(PermintaanDanaService::class)->approve(
                $id,
                $request->user(),
                $request->input('catatan_finance'),
                $buktiPath
            );
        } catch (PermintaanSudahDiprosesException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permintaan dana berhasil disetujui.');
    }

    /**
     * Tolak permintaan dana (wajib sertakan catatan alasan).
     */
    public function reject(Request $request, string $id): RedirectResponse
    {
        $permintaan = KPermintDana::findOrFail($id);
        Gate::forUser($request->user())->authorize('reject', $permintaan);

        $data = $request->validate([
            'catatan_finance' => [
                'required',
                'string',
                'max:500',
                'not_regex:/<\s*(script|iframe|object|embed)|javascript\s*:|on\w+\s*=|&#(?:x0*3c|60);?/i',
            ],
        ], [
            'catatan_finance.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            app(PermintaanDanaService::class)->reject(
                $id,
                $request->user(),
                $data['catatan_finance']
            );
        } catch (PermintaanSudahDiprosesException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permintaan dana telah ditolak.');
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // BAGIAN KADIV — Mengajukan dan melihat riwayat
    // ═══════════════════════════════════════════════════════════════════════════

    /**
     * Form pengajuan dana (semua Kadiv).
     */
    public function create(): View
    {
        $user = Auth::user();
        $divisiId = $user->karyawan?->divisi_id_divisi;
        $periode = now()->format('Y-m');

        // Hitung sisa pagu divisi untuk periode ini
        $totalAlokasi = KeuanganAldiv::where('divisi_id_divisi', $divisiId)
            ->where('periode', $periode)
            ->sum('nominal_alokasi');

        $totalTerpakai = KPengeluaran::where('divisi_id_divisi', $divisiId)
            ->whereYear('tanggal_cair', now()->year)
            ->whereMonth('tanggal_cair', now()->month)
            ->sum('nominal');

        $sisaPagu = $totalAlokasi - $totalTerpakai;

        return view('kadiv.pengajuanDana', compact('sisaPagu', 'totalAlokasi', 'totalTerpakai', 'periode'));
    }

    /**
     * Simpan pengajuan dana baru (semua Kadiv).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul_pengajuan' => [
                'required',
                'string',
                'max:250',
                'not_regex:/<\s*(script|iframe|object|embed)|javascript\s*:|on\w+\s*=|&#(?:x0*3c|60);?/i',
            ],
            'keperluan' => [
                'required',
                'string',
                'max:250',
                'not_regex:/<\s*(script|iframe|object|embed)|javascript\s*:|on\w+\s*=|&#(?:x0*3c|60);?/i',
            ],
            'waktu_tenggat' => ['required', 'date', 'after_or_equal:today'],
            'nominal_diajukan' => ['required', 'numeric', 'min:1'],
            'lampiran_proposal' => ['nullable', 'file', 'mimes:pdf,xlsx,xls,doc,docx', 'max:5120'],
        ], [
            'waktu_tenggat.required' => 'Waktu tenggat wajib diisi.',
            'waktu_tenggat.date' => 'Format waktu tenggat tidak valid.',
            'waktu_tenggat.after_or_equal' => 'Waktu tenggat minimal hari ini.',
        ]);

        if ($request->hasFile('lampiran_proposal')) {
            $data['lampiran_proposal'] = FileStorage::storeWithOriginalName(
                $request->file('lampiran_proposal'),
                'keuangan/proposal'
            );
        }

        $user = Auth::user();
        $count = KPermintDana::count();

        $divisiKode = strtoupper($user->karyawan?->divisi?->kode_divisi ?? 'XX');
        $data['id_kpd'] = 'KPD'.str_pad($count + 1, 5, '0', STR_PAD_LEFT);
        $data['nomor_pengajuan'] = 'REQ'.now()->format('ym').str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        $data['status'] = KPermintDana::STATUS_MENUNGGU;
        $data['divisi_id_divisi'] = $user->karyawan?->divisi_id_divisi;
        $data['user_id_user'] = $user->id_user;

        $permintaan = KPermintDana::create($data);

        $pengirim = $user->karyawan?->nama ?? $user->username;
        app(NotifyFinanceUsers::class)(
            'Pengajuan Dana Baru',
            'Pengajuan "'.$permintaan->judul_pengajuan.'" ('.$permintaan->nomor_pengajuan.') dari '
                .$pengirim.' menunggu verifikasi Finance.',
            Notifikasi::RELATED_PERMINTAAN_DANA,
            $permintaan->id_kpd,
        );

        return redirect()->route($this->pengajuanRiwayatRoute())
            ->with('success', 'Pengajuan dana berhasil dikirim ke Finance.');
    }

    /**
     * Riwayat pengajuan dana untuk divisi user yang sedang login.
     */
    public function riwayat(): View
    {
        $user = Auth::user();
        $divisiId = $user->karyawan?->divisi_id_divisi;

        $riwayat = KPermintDana::where('divisi_id_divisi', $divisiId)
            ->with('disetujuiOleh.karyawan')
            ->latest()
            ->paginate(10);

        return view('kadiv.riwayatPengajuanDana', compact('riwayat'));
    }

    /**
     * Form edit pengajuan dana (hanya jika status masih menunggu).
     */
    public function edit(string $id): View|RedirectResponse
    {
        $permintaan = $this->findOwnedPermintaan($id);

        if (! $permintaan->isMenunggu()) {
            return redirect()->route($this->pengajuanRiwayatRoute())
                ->with('error', 'Pengajuan yang sudah diproses tidak dapat diubah.');
        }

        return view('kadiv.editPengajuanDana', compact('permintaan'));
    }

    /**
     * Simpan perubahan pengajuan dana (hanya jika status masih menunggu).
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $permintaan = $this->findOwnedPermintaan($id);

        if (! $permintaan->isMenunggu()) {
            return redirect()->route($this->pengajuanRiwayatRoute())
                ->with('error', 'Pengajuan yang sudah diproses tidak dapat diubah.');
        }

        $data = $request->validate([
            'judul_pengajuan' => [
                'required',
                'string',
                'max:250',
                'not_regex:/<\s*(script|iframe|object|embed)|javascript\s*:|on\w+\s*=|&#(?:x0*3c|60);?/i',
            ],
            'keperluan' => [
                'required',
                'string',
                'max:250',
                'not_regex:/<\s*(script|iframe|object|embed)|javascript\s*:|on\w+\s*=|&#(?:x0*3c|60);?/i',
            ],
            'waktu_tenggat' => ['required', 'date', 'after_or_equal:today'],
            'nominal_diajukan' => ['required', 'numeric', 'min:1'],
            'lampiran_proposal' => ['nullable', 'file', 'mimes:pdf,xlsx,xls,doc,docx', 'max:5120'],
        ], [
            'waktu_tenggat.required' => 'Waktu tenggat wajib diisi.',
            'waktu_tenggat.date' => 'Format waktu tenggat tidak valid.',
            'waktu_tenggat.after_or_equal' => 'Waktu tenggat minimal hari ini.',
        ]);

        if ($request->hasFile('lampiran_proposal')) {
            if (filled($permintaan->lampiran_proposal)) {
                Storage::disk('private')->delete($permintaan->lampiran_proposal);
            }

            $data['lampiran_proposal'] = $request->file('lampiran_proposal')
                ->store('keuangan/proposal', 'private');
        }

        $permintaan->update($data);

        return redirect()->route($this->pengajuanRiwayatRoute())
            ->with('success', 'Pengajuan dana '.$permintaan->nomor_pengajuan.' berhasil diperbarui.');
    }

    /**
     * Hapus pengajuan dana (hanya jika status masih menunggu).
     */
    public function destroy(string $id): RedirectResponse
    {
        $permintaan = $this->findOwnedPermintaan($id);

        if (! $permintaan->isMenunggu()) {
            return redirect()->route($this->pengajuanRiwayatRoute())
                ->with('error', 'Pengajuan yang sudah diproses tidak dapat dihapus.');
        }

        if (filled($permintaan->lampiran_proposal)) {
            Storage::disk('private')->delete($permintaan->lampiran_proposal);
        }

        $nomor = $permintaan->nomor_pengajuan;
        $permintaan->delete();

        return redirect()->route($this->pengajuanRiwayatRoute())
            ->with('success', 'Pengajuan dana '.$nomor.' berhasil dihapus.');
    }

    private function pengajuanRiwayatRoute(): string
    {
        return Auth::user()?->isCindyFinanceStaff()
            ? 'staff.pengajuanDana.riwayat'
            : 'kadiv.pengajuanDana.riwayat';
    }

    private function findOwnedPermintaan(string $id): KPermintDana
    {
        $user = Auth::user();
        $divisiId = $user->karyawan?->divisi_id_divisi;

        return KPermintDana::where('id_kpd', $id)
            ->where('divisi_id_divisi', $divisiId)
            ->firstOrFail();
    }
}
