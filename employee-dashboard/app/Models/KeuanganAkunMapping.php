<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mapping akun COA untuk jurnal otomatis transaksi kas.
 *
 * Untuk kas masuk, kategori pemasukan menentukan pasangan akun debit/kredit
 * yang dipakai JurnalEntryService saat membuat jurnal otomatis.
 */
class KeuanganAkunMapping extends Model
{
    protected $table = 'keuangan_akun_mappings';

    protected $fillable = [
        'jenis',
        'kategori',
        'akun_debit_id',
        'akun_kredit_id',
    ];

    public const JENIS_PEMASUKAN = 'pemasukan';

    public const JENIS_PENGELUARAN = 'pengeluaran';

    /**
     * Default akun per kategori kas masuk (kode COA). Nilai ini dipakai saat
     * mapping belum dikustomisasi Finance dan menjadi prefill awal form mapping.
     */
    public const DEFAULT_PEMASUKAN = [
        'Proyek' => ['debit' => '1110', 'kredit' => '4100'],
        'Layanan / Jasa' => ['debit' => '1110', 'kredit' => '4110'],
        'Suntikan Modal' => ['debit' => '1110', 'kredit' => '3210'],
        'Investasi' => ['debit' => '1110', 'kredit' => '7300'],
        'Lain-lain' => ['debit' => '1110', 'kredit' => '7500'],
    ];

    public function debitAccount(): BelongsTo
    {
        return $this->belongsTo(CoaAkun::class, 'akun_debit_id');
    }

    public function creditAccount(): BelongsTo
    {
        return $this->belongsTo(CoaAkun::class, 'akun_kredit_id');
    }

    public function scopePemasukan($query)
    {
        return $query->where('jenis', self::JENIS_PEMASUKAN);
    }

    /**
     * Buat baris default untuk semua kategori pemasukan yang akunnya tersedia.
     * Aman diulang (firstOrCreate) dan tidak menimpa mapping yang sudah ada.
     */
    public static function ensurePemasukanDefaults(): void
    {
        $kodeDipakai = [];
        foreach (self::DEFAULT_PEMASUKAN as $pasangan) {
            $kodeDipakai[] = $pasangan['debit'];
            $kodeDipakai[] = $pasangan['kredit'];
        }

        $akunIds = CoaAkun::whereIn('kode', array_unique($kodeDipakai))
            ->where('aktif', true)
            ->pluck('id', 'kode');

        foreach (self::DEFAULT_PEMASUKAN as $kategori => $pasangan) {
            $debitId = $akunIds[$pasangan['debit']] ?? null;
            $kreditId = $akunIds[$pasangan['kredit']] ?? null;

            if ($debitId === null || $kreditId === null) {
                continue;
            }

            self::firstOrCreate(
                [
                    'jenis' => self::JENIS_PEMASUKAN,
                    'kategori' => $kategori,
                ],
                [
                    'akun_debit_id' => $debitId,
                    'akun_kredit_id' => $kreditId,
                ]
            );
        }
    }
}
