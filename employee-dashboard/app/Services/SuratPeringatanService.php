<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Karyawan;
use App\Models\SuratPeringatan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Single entry point for Surat Peringatan state transitions.
 *
 * Every transition takes a row lock, re-checks the current state, and applies
 * any evidence guard inside the same transaction so two concurrent actions
 * cannot both advance the same SP.
 */
class SuratPeringatanService
{
    public const HRD_DECIDABLE = [
        SuratPeringatan::STATUS_KANDIDAT,
        SuratPeringatan::STATUS_KEMBALI_KE_HRD,
    ];

    public function evidenceIsValid(SuratPeringatan $suratPeringatan, bool $lock = false): bool
    {
        $ids = array_values(array_unique(array_filter(
            $suratPeringatan->attendance_ids ?? [],
            fn ($id) => $id !== null && $id !== ''
        )));

        if ($ids === []) {
            return false;
        }

        $query = Attendance::query()->whereIn('id', $ids);
        if ($lock) {
            $query->lockForUpdate();
        }

        $rows = $query->get(['id', 'status', 'is_confirmed']);

        return $rows->count() === count($ids)
            && $rows->every(fn (Attendance $row) => $row->status === 'alpha' && $row->is_confirmed);
    }

    public function forward(SuratPeringatan $suratPeringatan, string $actorId, ?Karyawan $legal): SuratPeringatan
    {
        return $this->transition(
            $suratPeringatan,
            self::HRD_DECIDABLE,
            SuratPeringatan::STATUS_DITERUSKAN_LEGAL,
            function (SuratPeringatan $fresh) use ($actorId, $legal): void {
                $fresh->fill([
                    'forwarded_by' => $actorId,
                    'forwarded_to_legal_at' => now(),
                    'legal_karyawan_id_karyawan' => $legal?->id_karyawan,
                    'sp_number' => $fresh->sp_number ?: 'SP-'.$fresh->id,
                    // A re-forwarded SP starts a fresh Legal review.
                    'catatan' => null,
                    'issued_at' => null,
                    'file' => null,
                ]);
            },
            requireEvidence: true,
        );
    }

    public function cancel(SuratPeringatan $suratPeringatan, ?string $note = null): SuratPeringatan
    {
        return $this->transition(
            $suratPeringatan,
            self::HRD_DECIDABLE,
            SuratPeringatan::STATUS_DIBATALKAN,
            fn (SuratPeringatan $fresh) => $fresh->fill([
                'catatan' => filled($note) ? $note : $fresh->catatan,
            ]),
        );
    }

    public function issue(SuratPeringatan $suratPeringatan, string $filePath): SuratPeringatan
    {
        return $this->transition(
            $suratPeringatan,
            [SuratPeringatan::STATUS_DITERUSKAN_LEGAL],
            SuratPeringatan::STATUS_DITERBITKAN,
            fn (SuratPeringatan $fresh) => $fresh->fill([
                'file' => $filePath,
                'issued_at' => now(),
            ]),
            requireEvidence: true,
        );
    }

    public function complete(SuratPeringatan $suratPeringatan): SuratPeringatan
    {
        return $this->transition(
            $suratPeringatan,
            [SuratPeringatan::STATUS_DITERBITKAN],
            SuratPeringatan::STATUS_SELESAI,
        );
    }

    public function returnToHrd(SuratPeringatan $suratPeringatan, string $note): SuratPeringatan
    {
        return $this->transition(
            $suratPeringatan,
            [SuratPeringatan::STATUS_DITERUSKAN_LEGAL],
            SuratPeringatan::STATUS_KEMBALI_KE_HRD,
            fn (SuratPeringatan $fresh) => $fresh->fill(['catatan' => $note]),
        );
    }

    /**
     * @param  array<int, string>  $allowedFrom
     */
    private function transition(
        SuratPeringatan $suratPeringatan,
        array $allowedFrom,
        string $to,
        ?callable $apply = null,
        bool $requireEvidence = false,
    ): SuratPeringatan {
        return DB::transaction(function () use ($suratPeringatan, $allowedFrom, $to, $apply, $requireEvidence) {
            $fresh = SuratPeringatan::query()
                ->whereKey($suratPeringatan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($fresh->status, $allowedFrom, true)) {
                throw new ConflictHttpException('Status SP sudah berubah. Muat ulang halaman lalu coba lagi.');
            }

            if ($requireEvidence && ! $this->evidenceIsValid($fresh, lock: true)) {
                throw new ConflictHttpException('Bukti alpha untuk SP ini sudah tidak valid. Perbaiki atau kembalikan SP terlebih dahulu.');
            }

            $fresh->status = $to;
            if ($apply) {
                $apply($fresh);
            }
            $fresh->save();

            return $fresh;
        });
    }
}
