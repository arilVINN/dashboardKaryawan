<?php

namespace App\Support;

use App\Models\Divisi;
use App\Models\User2;

/**
 * Mengatur hak akses halaman Tracking Event:
 * hanya dapat diakses oleh Divisi Academic Event (kode AE / nama mengandung "academic event")
 * serta Direktur / Superadmin.
 */
class EventTrackingAccess
{
    public static function allows(?User2 $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isDirektur()) {
            return true;
        }

        $divisionId = $user->karyawan?->divisi_id_divisi;
        if (! $divisionId) {
            return false;
        }

        $division = Divisi::query()->find($divisionId, ['kode_divisi', 'nama_divisi']);
        if (! $division) {
            return false;
        }

        $kode = strtoupper(trim((string) $division->kode_divisi));
        $nama = strtolower(trim((string) $division->nama_divisi));

        return $kode === 'AE'
            || str_contains($nama, 'academic event')
            || str_contains($nama, 'event');
    }
}
