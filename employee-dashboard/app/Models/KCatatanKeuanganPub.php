<?php

namespace App\Models;

use App\Helpers\FormatAkuntansi;
use App\Support\StatusPalette;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KCatatanKeuanganPub extends Model
{
    protected $table = 'kcatatan_keuangan_pub';

    protected $primaryKey = 'id_catatan';

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_BELUM_LUNAS = 'belum_lunas';

    public const STATUS_DP = 'dp';

    public const STATUS_GRATIS = 'gratis';

    public const STATUS_LUNAS = 'lunas';

    public const STATUS_SEBAGIAN = 'sebagian';

    /** Status pelunasan klien/penulis. */
    public const CLIENT_STATUS_OPTIONS = [
        self::STATUS_LUNAS => 'Lunas',
        self::STATUS_DP => 'DP',
        self::STATUS_GRATIS => 'Gratis',
        self::STATUS_BELUM_LUNAS => 'Belum Lunas',
    ];

    /** Status pelunasan pihak ketiga. */
    public const VENDOR_STATUS_OPTIONS = [
        self::STATUS_LUNAS => 'Lunas',
        self::STATUS_SEBAGIAN => 'Sebagian',
        self::STATUS_BELUM_LUNAS => 'Belum Lunas',
    ];

    protected $fillable = [
        'id_catatan',
        'nama_penulis',
        'judul_buku',
        'harga_deal',
        'dp_kode_invoice',
        'jumlah_dp_masuk',
        'tanggal_dp',
        'bukti_tf_dp',
        'status_pelunasan',
        'invoice_pelunasan',
        'tanggal_pelunasan',
        'bukti_tf_pelunasan',
        'nama_pihak_ketiga',
        'kode_invoice_vendor',
        'jumlah_dp_vendor',
        'tanggal_dp_vendor',
        'bukti_dp_vendor',
        'status_pelunasan_vendor',
        'jumlah_pelunasan_vendor',
        'tanggal_pelunasan_vendor',
        'bukti_pelunasan_vendor',
        'divisi_id_divisi',
        'user_id_user',
    ];

    protected $casts = [
        'harga_deal' => 'float',
        'jumlah_dp_masuk' => 'float',
        'jumlah_dp_vendor' => 'float',
        'jumlah_pelunasan_vendor' => 'float',
        'tanggal_dp' => 'date',
        'tanggal_pelunasan' => 'date',
        'tanggal_dp_vendor' => 'date',
        'tanggal_pelunasan_vendor' => 'date',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id_divisi', 'id_divisi');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User2::class, 'user_id_user', 'id_user');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function getHargaDealFormattedAttribute(): string
    {
        return FormatAkuntansi::formatRupiah($this->harga_deal);
    }

    public function getStatusPelunasanLabelAttribute(): string
    {
        return self::CLIENT_STATUS_OPTIONS[$this->status_pelunasan] ?? ucfirst((string) $this->status_pelunasan);
    }

    public function getStatusPelunasanPaletteAttribute(): array
    {
        $key = match ($this->status_pelunasan) {
            self::STATUS_LUNAS => 'disetujui',
            self::STATUS_DP => 'baru',
            self::STATUS_GRATIS => 'dicairkan',
            default => 'menunggu',
        };

        return StatusPalette::STATUSES[$key];
    }

    public function getStatusVendorLabelAttribute(): string
    {
        return self::VENDOR_STATUS_OPTIONS[$this->status_pelunasan_vendor] ?? ucfirst((string) $this->status_pelunasan_vendor);
    }

    public function getStatusVendorPaletteAttribute(): array
    {
        $key = match ($this->status_pelunasan_vendor) {
            self::STATUS_LUNAS => 'disetujui',
            self::STATUS_SEBAGIAN => 'baru',
            default => 'menunggu',
        };

        return StatusPalette::STATUSES[$key];
    }

    /** Nominal pelunasan klien = harga deal dikurangi DP yang sudah masuk. */
    public function getJumlahPelunasanKlienAttribute(): float
    {
        if ($this->status_pelunasan !== self::STATUS_LUNAS) {
            return 0.0;
        }

        return max((float) $this->harga_deal - (float) ($this->jumlah_dp_masuk ?? 0), 0.0);
    }
}
