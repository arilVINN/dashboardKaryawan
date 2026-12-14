<?php

namespace App\Support;

use App\Models\Divisi;
use App\Models\User2;

/**
 * Mengatur hak akses halaman Project Tracking Buku:
 * hanya dapat diakses oleh Divisi Publikasi Buku (kode PB / nama mengandung "buku")
 * serta Direktur / Superadmin.
 */
class BookTrackingAccess
{
    /**
     * @return list<string>
     */
    public static function bookDivisionIds(): array
    {
        return Divisi::query()
            ->get(['id_divisi', 'kode_divisi', 'nama_divisi'])
            ->filter(fn (Divisi $division): bool => self::isBookDivision($division))
            ->sortBy(fn (Divisi $division): int => strtoupper(trim((string) $division->kode_divisi)) === 'PB' ? 0 : 1)
            ->pluck('id_divisi')
            ->values()
            ->all();
    }

    public static function sharedDivisionId(): ?string
    {
        return self::bookDivisionIds()[0] ?? null;
    }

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

        return self::isBookDivision($division);
    }

    private static function isBookDivision(Divisi $division): bool
    {
        $kode = strtoupper(trim((string) $division->kode_divisi));
        $nama = strtolower(trim((string) $division->nama_divisi));

        return $kode === 'PB'
            || str_contains($nama, 'publikasi buku')
            || str_contains($nama, 'penerbit buku');
    }
}
