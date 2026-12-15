<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTracking extends Model
{
    protected $table = 'event_trackings';

    public const STATUS_BELUM_DIMULAI = 'belum_dimulai';

    public const STATUS_ON_PROGRESS = 'on_progress';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_OPTIONS = [
        self::STATUS_BELUM_DIMULAI => 'Belum dimulai',
        self::STATUS_ON_PROGRESS => 'On Progress',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const BULAN_OPTIONS = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];

    protected $fillable = [
        'divisi_id_divisi',
        'created_by_user_id',
        'no_urut',
        'data',
        'link',
        'pelaksanaan',
        'bulan',
        'status',
        'estimasi_revenue',
        'estimasi_pengeluaran',
    ];

    protected $casts = [
        'no_urut' => 'integer',
        'estimasi_revenue' => 'integer',
        'estimasi_pengeluaran' => 'integer',
    ];

    public function getNetProfitAttribute(): int
    {
        return (int) ($this->estimasi_revenue ?? 0) - (int) ($this->estimasi_pengeluaran ?? 0);
    }

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id_divisi', 'id_divisi');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User2::class, 'created_by_user_id', 'id_user');
    }
}
