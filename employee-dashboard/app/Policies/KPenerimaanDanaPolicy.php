<?php

namespace App\Policies;

use App\Models\KPenerimaanDana;
use App\Models\User2;

class KPenerimaanDanaPolicy
{
    /**
     * Hanya Kadiv Finance (atau superadmin) yang boleh menerima/menolak
     * penerimaan dana, dan bukan pengaju sendiri. Direktur/Direksi read-only.
     */
    public function decide(User2 $user, KPenerimaanDana $penerimaan): bool
    {
        $role = strtolower(trim((string) $user->role?->nama_role));

        if (in_array($role, ['direktur', 'direksi'], true)) {
            return false;
        }

        return $user->isKadivFinance()
            && $penerimaan->user_id_user !== $user->id_user;
    }
}
