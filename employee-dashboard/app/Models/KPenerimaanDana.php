<?php

namespace App\Models;

use App\Helpers\FormatAkuntansi;
use App\Support\StatusPalette;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KPenerimaanDana extends Model
{
    protected $table = 'kpenerimaan_dana';

    protected $primaryKey = 'id_penerimaan';

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    /** Label + StatusPalette key for each workflow state. */
    public const STATUS_OPTIONS = [
        self::STATUS_MENUNGGU => ['label' => 'Menunggu verifikasi', 'palette' => 'menunggu'],
        self::STATUS_DITERIMA => ['label' => 'Diterima', 'palette' => 'disetujui'],
        self::STATUS_DITOLAK => ['label' => 'Ditolak', 'palette' => 'ditolak'],
    ];

    protected $fillable = [
        'id_penerimaan',
        'nomor_penerimaan',
        'judul_penerimaan',
        'sumber_dana',
        'nominal_diterima',
        'tanggal_terima',
        'keterangan',
        'invoice',
        'bukti_transfer',
        'status',
        'divisi_id_divisi',
        'user_id_user',
    ];

    protected $casts = [
        'nominal_diterima' => 'float',
        'tanggal_terima' => 'date',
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

    public function pengirim(): BelongsTo
    {
        return $this->createdBy();
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function getNominalFormattedAttribute(): string
    {
        return FormatAkuntansi::formatRupiah($this->nominal_diterima);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_OPTIONS[$this->status]['label'] ?? ucfirst((string) $this->status);
    }

    public function getStatusPaletteAttribute(): array
    {
        $key = self::STATUS_OPTIONS[$this->status]['palette'] ?? 'menunggu';

        return StatusPalette::STATUSES[$key];
    }

    public function getBerkasLengkapAttribute(): bool
    {
        return filled($this->invoice) && filled($this->bukti_transfer);
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }
}
