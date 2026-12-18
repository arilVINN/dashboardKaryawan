<?php

namespace App\Services\Finance;

use App\Exceptions\PermintaanSudahDiprosesException;
use App\Models\AuditLog;
use App\Models\KPenerimaanDana;
use App\Models\Notifikasi;
use App\Models\User2;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Keputusan Finance atas penerimaan dana divisi: terima / tolak.
 *
 * Sama seperti alur permintaan dana, status diproses dalam transaksi dengan
 * lock baris, dicatat ke audit log, dan pengaju menerima notifikasi.
 */
class PenerimaanDanaService
{
    public function terima(string $id, User2 $user): KPenerimaanDana
    {
        return $this->putuskan($id, $user, KPenerimaanDana::STATUS_DITERIMA);
    }

    public function tolak(string $id, User2 $user): KPenerimaanDana
    {
        return $this->putuskan($id, $user, KPenerimaanDana::STATUS_DITOLAK);
    }

    private function putuskan(string $id, User2 $user, string $statusBaru): KPenerimaanDana
    {
        return DB::transaction(function () use ($id, $user, $statusBaru) {
            $penerimaan = KPenerimaanDana::with('divisi')
                ->lockForUpdate()
                ->findOrFail($id);

            // Bendung penolakan policy lebih dulu (Direktur/Direksi read-only,
            // non-Finance, dan pengaju sendiri tidak boleh memutuskan).
            abort_unless(Gate::forUser($user)->allows('decide', $penerimaan), 403);

            if ($penerimaan->status !== KPenerimaanDana::STATUS_MENUNGGU) {
                throw new PermintaanSudahDiprosesException('Penerimaan ini sudah diproses');
            }

            $penerimaan->update(['status' => $statusBaru]);

            $this->catatAudit($user, $penerimaan, $statusBaru);
            $this->notifyPengaju($user, $penerimaan, $statusBaru);

            return $penerimaan;
        });
    }

    private function catatAudit(User2 $user, KPenerimaanDana $penerimaan, string $statusBaru): void
    {
        $penerimaan->loadMissing('divisi');

        AuditLog::catat(
            $user->id_user,
            $statusBaru === KPenerimaanDana::STATUS_DITERIMA
                ? 'terima_penerimaan_dana'
                : 'tolak_penerimaan_dana',
            'penerimaan_dana',
            (string) $penerimaan->id_penerimaan,
            [
                'user_id' => $user->id_user,
                'user_nama' => $user->karyawan?->nama ?? $user->username,
                'waktu' => now()->toIso8601String(),
                'keputusan' => $statusBaru,
                'status_lama' => KPenerimaanDana::STATUS_MENUNGGU,
                'status_baru' => $statusBaru,
                'nominal' => (float) $penerimaan->nominal_diterima,
                'divisi_id' => $penerimaan->divisi_id_divisi,
                'divisi_nama' => $penerimaan->divisi?->nama_divisi,
            ]
        );
    }

    private function notifyPengaju(User2 $user, KPenerimaanDana $penerimaan, string $statusBaru): void
    {
        $diterima = $statusBaru === KPenerimaanDana::STATUS_DITERIMA;
        $actor = $user->karyawan?->nama ?? $user->username;

        Notifikasi::create([
            'id_notifikasi' => Notifikasi::generateId(),
            'judul_notifikasi' => $diterima ? 'Penerimaan Dana Diterima' : 'Penerimaan Dana Ditolak',
            'isi_notif' => 'Penerimaan "'.$penerimaan->judul_penerimaan.'" ('.$penerimaan->nomor_penerimaan.') '
                .($diterima ? 'diterima' : 'ditolak').' oleh '.$actor.'.',
            'related_type' => Notifikasi::RELATED_PENERIMAAN_DANA,
            'related_id' => $penerimaan->id_penerimaan,
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $penerimaan->user_id_user,
        ]);
    }
}
