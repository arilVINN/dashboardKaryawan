<?php

namespace App\Policies;

use App\Models\User2;

class PesanPolicy
{
    /**
     * HRD may message any active employee (staff, kadiv, hrd, direktur, superadmin),
     * except themselves or inactive employees.
     */
    public function create(User2 $user, User2 $recipient): bool
    {
        if ($recipient->id_user === $user->id_user) {
            return false;
        }

        $karyawan = $recipient->karyawan;

        if (! $karyawan) {
            return false;
        }

        $aktif = (bool) ($karyawan->aktif ?? true);
        $status = strtolower((string) ($karyawan->status_aktif ?? 'Aktif'));

        return $aktif && $status !== 'tidak aktif';
    }
}
