<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\KCatatanKeuanganPub;
use App\Models\User2;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Catatan Keuangan Divisi Publikasi Buku.
 *
 * Satu baris = satu buku, menggabungkan data klien/penulis (Table A) dan
 * data pihak ketiga (Table B) agar kedua sisi selalu sejajar.
 */
class CatatanKeuanganController extends Controller
{
    private const FILE_RULES = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];

    /** field => folder penyimpanan pada private disk. */
    private const FILE_FIELDS = [
        'bukti_tf_dp' => 'keuangan/catatan-keuangan/bukti-dp-klien',
        'bukti_tf_pelunasan' => 'keuangan/catatan-keuangan/bukti-pelunasan-klien',
        'bukti_dp_vendor' => 'keuangan/catatan-keuangan/bukti-dp-vendor',
        'bukti_pelunasan_vendor' => 'keuangan/catatan-keuangan/bukti-pelunasan-vendor',
    ];

    public function index(Request $request): View
    {
        $divisiId = $this->divisionId();

        $statusKlien = (string) $request->query('status_klien', '');
        $statusVendor = (string) $request->query('status_vendor', '');

        $query = KCatatanKeuanganPub::where('divisi_id_divisi', $divisiId);

        if (array_key_exists($statusKlien, KCatatanKeuanganPub::CLIENT_STATUS_OPTIONS)) {
            $query->where('status_pelunasan', $statusKlien);
        }

        if (array_key_exists($statusVendor, KCatatanKeuanganPub::VENDOR_STATUS_OPTIONS)) {
            $query->where('status_pelunasan_vendor', $statusVendor);
        }

        $rows = (clone $query)
            ->with('createdBy.karyawan')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $semua = (clone $query)->get([
            'harga_deal',
            'jumlah_dp_masuk',
            'status_pelunasan',
            'jumlah_dp_vendor',
            'jumlah_pelunasan_vendor',
        ]);

        $nilaiDeal = $semua->sum(fn ($row) => (float) $row->harga_deal);

        $uangMasuk = $semua->sum(function ($row) {
            $dp = (float) ($row->jumlah_dp_masuk ?? 0);
            $pelunasan = $row->status_pelunasan === KCatatanKeuanganPub::STATUS_LUNAS
                ? max((float) $row->harga_deal - $dp, 0)
                : 0;

            return $dp + $pelunasan;
        });

        $biayaPihakKetiga = $semua->sum(fn ($row) => (float) ($row->jumlah_dp_vendor ?? 0))
            + $semua->sum(fn ($row) => (float) ($row->jumlah_pelunasan_vendor ?? 0));

        return view('kadiv.catatanKeuangan', [
            'rows' => $rows,
            'nilaiDeal' => $nilaiDeal,
            'uangMasuk' => $uangMasuk,
            'biayaPihakKetiga' => $biayaPihakKetiga,
            'estimasiMargin' => $nilaiDeal - $biayaPihakKetiga,
            'statusKlien' => $statusKlien,
            'statusVendor' => $statusVendor,
            'statusKlienOptions' => KCatatanKeuanganPub::CLIENT_STATUS_OPTIONS,
            'statusVendorOptions' => KCatatanKeuanganPub::VENDOR_STATUS_OPTIONS,
            'divisiNama' => Auth::user()->karyawan?->divisi?->nama_divisi ?? 'Divisi Anda',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $next = KCatatanKeuanganPub::count() + 1;

        do {
            $id = 'CKP'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (KCatatanKeuanganPub::whereKey($id)->exists());

        $data['id_catatan'] = $id;
        $data['divisi_id_divisi'] = $this->divisionId();
        $data['user_id_user'] = Auth::id();

        KCatatanKeuanganPub::create($this->storeFiles($request, $data));

        return redirect()->route($this->catatanRoute())
            ->with('success', 'Catatan keuangan berhasil ditambahkan.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $catatan = $this->findOwned($id);

        $data = $this->validated($request);

        foreach (self::FILE_FIELDS as $field => $folder) {
            if (! $request->hasFile($field)) {
                continue;
            }

            FileStorage::delete($catatan->{$field});
            $data[$field] = $request->file($field)->store($folder, 'private');
        }

        $catatan->update($data);

        return redirect()->route($this->catatanRoute())
            ->with('success', 'Catatan keuangan berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $catatan = $this->findOwned($id);

        foreach (array_keys(self::FILE_FIELDS) as $field) {
            FileStorage::delete($catatan->{$field});
        }

        $catatan->delete();

        return redirect()->route($this->catatanRoute())
            ->with('success', 'Catatan keuangan berhasil dihapus.');
    }

    private function catatanRoute(): string
    {
        return Auth::user()?->isCindyFinanceStaff()
            ? 'staff.catatanKeuangan'
            : 'kadiv.catatanKeuangan';
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nama_penulis' => ['required', 'string', 'max:150'],
            'judul_buku' => ['required', 'string', 'max:250'],
            'harga_deal' => ['required', 'numeric', 'min:0'],
            'dp_kode_invoice' => ['nullable', 'string', 'max:100'],
            'jumlah_dp_masuk' => ['nullable', 'numeric', 'min:0'],
            'tanggal_dp' => ['nullable', 'date'],
            'bukti_tf_dp' => self::FILE_RULES,
            'status_pelunasan' => ['nullable', 'in:belum_lunas,lunas'],
            'invoice_pelunasan' => ['nullable', 'string', 'max:100'],
            'tanggal_pelunasan' => ['nullable', 'date'],
            'bukti_tf_pelunasan' => self::FILE_RULES,
            'nama_pihak_ketiga' => ['nullable', 'string', 'max:150'],
            'kode_invoice_vendor' => ['nullable', 'string', 'max:100'],
            'jumlah_dp_vendor' => ['nullable', 'numeric', 'min:0'],
            'tanggal_dp_vendor' => ['nullable', 'date'],
            'bukti_dp_vendor' => self::FILE_RULES,
            'status_pelunasan_vendor' => ['nullable', 'in:belum_lunas,lunas'],
            'jumlah_pelunasan_vendor' => ['nullable', 'numeric', 'min:0'],
            'tanggal_pelunasan_vendor' => ['nullable', 'date'],
            'bukti_pelunasan_vendor' => self::FILE_RULES,
        ], [
            'bukti_tf_dp.mimes' => 'Bukti TF DP klien harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'bukti_tf_pelunasan.mimes' => 'Bukti TF pelunasan klien harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'bukti_dp_vendor.mimes' => 'Bukti DP pihak ketiga harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
            'bukti_pelunasan_vendor.mimes' => 'Bukti pelunasan pihak ketiga harus berupa PDF, JPG, JPEG, PNG, atau WEBP.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function storeFiles(Request $request, array $data): array
    {
        foreach (self::FILE_FIELDS as $field => $folder) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store($folder, 'private');
            }
        }

        return $data;
    }

    private function findOwned(string $id): KCatatanKeuanganPub
    {
        return KCatatanKeuanganPub::where('id_catatan', $id)
            ->where('divisi_id_divisi', $this->divisionId())
            ->firstOrFail();
    }

    private function divisionId(): string
    {
        $user = Auth::user();
        $divisiId = $user?->karyawan?->divisi_id_divisi;

        if (! $divisiId && $user instanceof User2 && $user->isCindyFinanceStaff()) {
            $divisiId = Divisi::where('kode_divisi', 'PB')
                ->value('id_divisi');
        }

        abort_if(! $divisiId, 403);

        return (string) $divisiId;
    }
}
