<?php

namespace App\Support;

use App\Models\Divisi;
use App\Models\User2;

/**
 * Mengatur hak akses halaman Tracking Publikasi Jurnal:
 * hanya dapat diakses oleh Divisi Publikasi Jurnal (kode PJ / nama mengandung "jurnal")
 * serta Direktur / Superadmin.
 */
class JournalTrackingAccess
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

        return $kode === 'PJ'
            || str_contains($nama, 'publikasi jurnal')
            || str_contains($nama, 'jurnal');
    }
}
