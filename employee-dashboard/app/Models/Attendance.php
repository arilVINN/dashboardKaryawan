<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'karyawan_id_karyawan',
        'date',
        'clock_in',
        'clock_out',
        'status',
        'source',
        'late_minutes',
        'distance_m',
        'outside_geofence',
        'has_missing_location',
        'has_low_accuracy',
        'punch_note',
        'surat_izin_id_surat',
        'attendance_import_id',
        'is_confirmed',
        'confirmed_by',
        'confirmed_at',
        'manual_status',
        'manual_status_by',
        'manual_status_at',
        'manual_note',
    ];

    protected $casts = [
        'date' => 'date',
        'late_minutes' => 'integer',
        'distance_m' => 'integer',
        'outside_geofence' => 'boolean',
        'has_missing_location' => 'boolean',
        'has_low_accuracy' => 'boolean',
        'is_confirmed' => 'boolean',
        'confirmed_at' => 'datetime',
        'manual_status_at' => 'datetime',
    ];

    public const STATUSES = [
        'hadir',
        'terlambat',
        'izin',
        'sakit',
        'cuti',
        'dinas',
        'alpha',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id_karyawan', 'id_karyawan');
    }

    public function suratIzin(): BelongsTo
    {
        return $this->belongsTo(SuratIzin::class, 'surat_izin_id_surat', 'id_surat');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(AttendanceImport::class, 'attendance_import_id');
    }

    public function isFinalAlpha(): bool
    {
        return $this->status === 'alpha' && $this->is_confirmed;
    }
}
