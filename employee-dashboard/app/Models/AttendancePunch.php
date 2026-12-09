<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendancePunch extends Model
{
    protected $fillable = [
        'karyawan_id_karyawan',
        'type',
        'occurred_at',
        'latitude',
        'longitude',
        'accuracy_m',
        'distance_m',
        'ip_address',
        'user_agent',
        'photo_path',
        'source',
        'recorded_by',
        'note',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'accuracy_m' => 'integer',
        'distance_m' => 'integer',
    ];

    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    public const SOURCE_WEB = 'web';

    public const SOURCE_MANUAL_HR = 'manual_hr';

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id_karyawan', 'id_karyawan');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User2::class, 'recorded_by', 'id_user');
    }
}
