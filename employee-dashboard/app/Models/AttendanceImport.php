<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceImport extends Model
{
    protected $fillable = [
        'file_name',
        'uploaded_by',
        'total_rows',
        'mapped_rows',
        'unmapped_rows',
        'unmapped_pins',
        'period_from',
        'period_to',
    ];

    protected $casts = [
        'unmapped_pins' => 'array',
        'period_from' => 'date',
        'period_to' => 'date',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User2::class, 'uploaded_by', 'id_user');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'attendance_import_id');
    }
}
