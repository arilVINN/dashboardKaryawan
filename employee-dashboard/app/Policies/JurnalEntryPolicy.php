<?php

namespace App\Policies;

use App\Models\User2;

/**
 * Hak akses Jurnal Umum mengikuti hak untuk membuka Rekap Laba/Rugi
 * (Kadiv Finance; Direktur/Direksi/Superadmin mewarisi akses finance).
 */
class JurnalEntryPolicy
{
    public function viewAny(User2 $user): bool
    {
        return $user->isKadivFinance();
    }

    public function view(User2 $user): bool
    {
        return $user->isKadivFinance();
    }

    public function create(User2 $user): bool
    {
        return $this->canWrite($user);
    }

    public function cancel(User2 $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User2 $user): bool
    {
        return $this->canWrite($user);
    }

    public function delete(User2 $user): bool
    {
        return $this->canWrite($user);
    }

    /**
     * Direktur/Direksi hanya boleh memantau (read-only); superadmin tetap boleh.
     */
    private function canWrite(User2 $user): bool
    {
        $role = strtolower(trim((string) $user->role?->nama_role));

        if (in_array($role, ['direktur', 'direksi'], true)) {
            return false;
        }

        return $user->isKadivFinance();
    }
}
