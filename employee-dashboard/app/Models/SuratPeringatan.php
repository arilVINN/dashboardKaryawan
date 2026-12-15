<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratPeringatan extends Model
{
    protected $table = 'surat_peringatan';

    protected $fillable = [
        'sp_number',
        'karyawan_id_karyawan',
        'level',
        'status',
        'trigger_start',
        'trigger_end',
        'attendance_ids',
        'confirmed_by',
        'confirmed_at',
        'forwarded_by',
        'forwarded_to_legal_at',
        'legal_karyawan_id_karyawan',
        'issued_at',
        'file',
        'catatan',
    ];

    protected $casts = [
        'level' => 'integer',
        'trigger_start' => 'date',
        'trigger_end' => 'date',
        'attendance_ids' => 'array',
        'confirmed_at' => 'datetime',
        'forwarded_to_legal_at' => 'datetime',
        'issued_at' => 'datetime',
    ];

    public const STATUS_KANDIDAT = 'kandidat';

    public const STATUS_DITERUSKAN_LEGAL = 'diteruskan_legal';

    public const STATUS_DITERBITKAN = 'diterbitkan';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUS_KEMBALI_KE_HRD = 'kembali_ke_hrd';

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id_karyawan', 'id_karyawan');
    }

    public function legalKaryawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'legal_karyawan_id_karyawan', 'id_karyawan');
    }

    /**
     * Every attendance row captured as evidence must still be a confirmed alpha.
     */
    public function hasValidEvidence(): bool
    {
        $ids = array_values(array_unique(array_filter(
            $this->attendance_ids ?? [],
            fn ($id) => $id !== null && $id !== ''
        )));

        if ($ids === []) {
            return false;
        }

        $rows = Attendance::query()
            ->whereIn('id', $ids)
            ->get(['id', 'status', 'is_confirmed']);

        return $rows->count() === count($ids)
            && $rows->every(fn (Attendance $row) => $row->status === 'alpha' && $row->is_confirmed);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_KANDIDAT => 'Kandidat (menunggu HRD)',
            self::STATUS_DITERUSKAN_LEGAL => 'Diteruskan ke Legal',
            self::STATUS_DITERBITKAN => 'Diterbitkan Legal',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            self::STATUS_KEMBALI_KE_HRD => 'Dikembalikan ke HRD',
            default => $this->status,
        };
    }
}
