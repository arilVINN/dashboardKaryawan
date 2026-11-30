<?php

namespace App\Support;

use App\Models\Pesan;
use App\Models\Tugas;
use App\Models\User2;

/**
 * Helper untuk menghitung apakah user punya pesan atau tugas baru
 * yang belum "dilihat" (berdasarkan kolom pesan_seen_at / tugas_seen_at di users2).
 */
class UnreadBadge
{
    /**
     * Apakah user punya pesan masuk baru yang belum dilihat?
     * "Baru" = created_at > pesan_seen_at (atau pesan_seen_at null).
     */
    public static function hasNewPesan(User2 $user): bool
    {
        $seenAt = $user->pesan_seen_at;

        return Pesan::query()
            ->where('penerima_id_user', $user->id_user)
            ->when($seenAt, fn ($q) => $q->where('created_at', '>', $seenAt))
            ->exists();
    }

    /**
     * Apakah user punya tugas baru yang belum dilihat?
     * "Baru" = tugas.created_at > tugas_seen_at (atau tugas_seen_at null).
     */
    public static function hasNewTugas(User2 $user): bool
    {
        $seenAt = $user->tugas_seen_at;
        $karyawanId = $user->karyawan_id_karyawan;

        if (! $karyawanId) {
            return false;
        }

        return Tugas::query()
            ->where('karyawan_id_karyawan', $karyawanId)
            ->when($seenAt, fn ($q) => $q->where('created_at', '>', $seenAt))
            ->exists();
    }

    /**
     * Tandai pesan sudah dilihat sekarang.
     */
    public static function markPesanSeen(User2 $user): void
    {
        $user->updateQuietly(['pesan_seen_at' => now()]);
    }

    /**
     * Tandai tugas sudah dilihat sekarang.
     */
    public static function markTugasSeen(User2 $user): void
    {
        $user->updateQuietly(['tugas_seen_at' => now()]);
    }
}
