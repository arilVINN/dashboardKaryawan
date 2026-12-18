<?php

namespace App\Http\Controllers\Finance;

use App\Actions\NotifyFinanceUsers;
use App\Http\Controllers\Controller;
use App\Models\KPenerimaanDana;
use App\Models\Notifikasi;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Penerimaan Dana — pencatatan dana yang diterima divisi (mis. Publikasi Buku)
 * beserta invoice dan bukti transfer.
 *
 * Alur: Kadiv divisi mencatat penerimaan → Finance mendapat notifikasi dan
 * memverifikasi pada modul keuangan.
 */
class PenerimaanDanaController extends Controller
{
    private const FILE_RULES = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];

    /**
     * Form pencatatan penerimaan dana (semua Kadiv).
     */
    public function create(): View
    {
        $user = Auth::user();
        $divisiId = $user->karyawan?->divisi_id_divisi;
        $periode = now()->format('Y-m');

        [$totalNominal, $totalTransaksi, $belumLengkap] = $this->ringkasan($divisiId, $periode);

        return view('kadiv.penerimaanDana', [
            'periode' => $periode,
            'divisiNama' => $user->karyawan?->divisi?->nama_divisi ?? 'Divisi Anda',
            'totalNominal' => $totalNominal,
            'totalTransaksi' => $totalTransaksi,
            'belumLengkap' => $belumLengkap,
        ]);
    }

    /**
     * Simpan penerimaan dana baru (semua Kadiv).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul_penerimaan' => ['required', 'string', 'max:250'],
            'sumber_dana' => ['required', 'string', 'max:150'],
            'nominal_diterima' => ['required', 'numeric', 'min:1'],
            'tanggal_terima' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'invoice' => self::FILE_RULES,
            'bukti_transfer' => self::FILE_RULES,
        ], [
            'tanggal_terima.required' => 'Tanggal terima wajib diisi.',
            'tanggal_terima.before_or_equal' => 'Tanggal terima tidak boleh melebihi hari ini.',
            'invoice.mimes' => 'Invoice harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'invoice.max' => 'Ukuran invoice maksimal 5MB.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 5MB.',
        ]);

        if ($request->hasFile('invoice')) {
            $data['invoice'] = $request->file('invoice')
                ->store('keuangan/penerimaan/invoice', 'private');
        }

        if ($request->hasFile('bukti_transfer')) {
            $data['bukti_transfer'] = $request->file('bukti_transfer')
                ->store('keuangan/penerimaan/bukti-transfer', 'private');
        }

        $user = Auth::user();
        $next = KPenerimaanDana::count() + 1;

        do {
            $id = 'PDN'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (KPenerimaanDana::whereKey($id)->exists());

        $data['id_penerimaan'] = $id;
        $data['nomor_penerimaan'] = 'RCV'.now()->format('ym')
            .str_pad((string) (KPenerimaanDana::count() + 1), 4, '0', STR_PAD_LEFT);
        $data['status'] = KPenerimaanDana::STATUS_MENUNGGU;
        $data['divisi_id_divisi'] = $user->karyawan?->divisi_id_divisi;
        $data['user_id_user'] = $user->id_user;

        $penerimaan = KPenerimaanDana::create($data);

        $pengirim = $user->karyawan?->nama ?? $user->username;
        app(NotifyFinanceUsers::class)(
            'Penerimaan Dana Baru',
            'Penerimaan dana "'.$penerimaan->judul_penerimaan.'" ('.$penerimaan->nomor_penerimaan.') dari '
                .$pengirim.' sebesar '.$penerimaan->nominal_formatted.' menunggu verifikasi Finance.',
            Notifikasi::RELATED_PENERIMAAN_DANA,
            $penerimaan->id_penerimaan
        );

        return redirect()->route($this->penerimaanRiwayatRoute())
            ->with('success', 'Penerimaan dana berhasil dicatat.');
    }

    /**
     * Lengkapi / ganti invoice dan bukti transfer yang belum diunggah.
     */
    public function updateBerkas(Request $request, string $id): RedirectResponse
    {
        $penerimaan = $this->findOwned($id);

        $request->validate([
            'invoice' => self::FILE_RULES,
            'bukti_transfer' => self::FILE_RULES,
        ], [
            'invoice.mimes' => 'Invoice harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'invoice.max' => 'Ukuran invoice maksimal 5MB.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 5MB.',
        ]);

        if (! $request->hasFile('invoice') && ! $request->hasFile('bukti_transfer')) {
            return back()->with('error', 'Pilih minimal satu berkas untuk diunggah.');
        }

        if ($request->hasFile('invoice')) {
            FileStorage::delete($penerimaan->invoice);
            $penerimaan->invoice = $request->file('invoice')
                ->store('keuangan/penerimaan/invoice', 'private');
        }

        if ($request->hasFile('bukti_transfer')) {
            FileStorage::delete($penerimaan->bukti_transfer);
            $penerimaan->bukti_transfer = $request->file('bukti_transfer')
                ->store('keuangan/penerimaan/bukti-transfer', 'private');
        }

        $penerimaan->save();

        return redirect()->route($this->penerimaanRiwayatRoute())
            ->with('success', 'Berkas penerimaan dana berhasil diperbarui.');
    }

    private function penerimaanRiwayatRoute(): string
    {
        return Auth::user()?->isCindyFinanceStaff()
            ? 'staff.penerimaanDana.riwayat'
            : 'kadiv.penerimaanDana.riwayat';
    }

    /**
     * Riwayat penerimaan dana divisi user yang sedang login.
     */
    public function riwayat(): View
    {
        $user = Auth::user();
        $divisiId = $user->karyawan?->divisi_id_divisi;

        $riwayat = KPenerimaanDana::where('divisi_id_divisi', $divisiId)
            ->with('createdBy.karyawan')
            ->latest('tanggal_terima')
            ->latest()
            ->paginate(10);

        return view('kadiv.riwayatPenerimaanDana', [
            'riwayat' => $riwayat,
            'divisiNama' => $user->karyawan?->divisi?->nama_divisi ?? 'Divisi Anda',
        ]);
    }

    private function findOwned(string $id): KPenerimaanDana
    {
        $divisiId = Auth::user()->karyawan?->divisi_id_divisi;

        return KPenerimaanDana::where('id_penerimaan', $id)
            ->where('divisi_id_divisi', $divisiId)
            ->firstOrFail();
    }

    /**
     * @return array{0: float, 1: int, 2: int}
     */
    private function ringkasan(?string $divisiId, string $periode): array
    {
        [$tahun, $bulan] = explode('-', $periode);

        $query = KPenerimaanDana::where('divisi_id_divisi', $divisiId)
            ->whereYear('tanggal_terima', (int) $tahun)
            ->whereMonth('tanggal_terima', (int) $bulan);

        $totalNominal = (clone $query)->sum('nominal_diterima');
        $totalTransaksi = (clone $query)->count();
        $belumLengkap = (clone $query)
            ->where(function ($builder) {
                $builder->whereNull('invoice')->orWhereNull('bukti_transfer');
            })
            ->count();

        return [$totalNominal, $totalTransaksi, $belumLengkap];
    }
}
