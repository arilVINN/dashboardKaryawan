<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAuditLog extends Model
{
    protected $fillable = [
        'attendance_id',
        'karyawan_id_karyawan',
        'date',
        'changes',
        'user_id',
    ];

    protected $casts = [
        'date' => 'date',
        'changes' => 'array',
    ];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id_karyawan', 'id_karyawan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User2::class, 'user_id', 'id_user');
    }
}
