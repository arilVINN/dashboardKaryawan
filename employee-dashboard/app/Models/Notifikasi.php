<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class Notifikasi extends Model
{
    protected $table = 'notifikasis';

    protected $primaryKey = 'id_notifikasi';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_notifikasi',
        'judul_notifikasi',
        'isi_notif',
        'tugas_id_tugas',
        'pesan_id_pesan',
        'related_type',
        'related_id',
        'tanggal_notifikasi',
        'user_id_user',
    ];

    // Generic notification targets. Task/message links keep using their
    // dedicated columns, but every other workflow record uses these.
    public const RELATED_TUGAS = 'tugas';

    public const RELATED_PESAN = 'pesan';

    public const RELATED_SURAT_IZIN = 'surat_izin';

    public const RELATED_BOOKING = 'booking';

    public const RELATED_PERMINTAAN_DANA = 'permintaan_dana';

    public const RELATED_PENERIMAAN_DANA = 'penerimaan_dana';

    public const RELATED_LAPORAN_LR = 'laporan_lr';

    public const RELATED_PAGU_ANGGARAN = 'pagu_anggaran';

    public const RELATED_SURAT_PERINGATAN = 'surat_peringatan';

    /**
     * Generate a unique notification id using the convention shared by the
     * notification creators across controllers, services and listeners.
     */
    public static function generateId(): string
    {
        do {
            $id = 'NTF'.strtoupper(substr(uniqid(), -8));
        } while (static::where('id_notifikasi', $id)->exists());

        return $id;
    }

    public function scopeWithoutExpiredBirthdays(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereRaw('LOWER(judul_notifikasi) NOT LIKE ?', ['%ulang tahun%'])
                ->orWhereDate('tanggal_notifikasi', now()->toDateString());
        });
    }

    public function user()
    {
        return $this->belongsTo(
            User2::class,
            'user_id_user',
            'id_user'
        );
    }

    public function tugas()
    {
        return $this->belongsTo(
            Tugas::class,
            'tugas_id_tugas',
            'id_tugas'
        );
    }

    public function pesan()
    {
        return $this->belongsTo(
            Pesan::class,
            'pesan_id_pesan',
            'id_pesan'
        );
    }

    /**
     * Notification body without legacy conversational prefixes.
     */
    public function displayMessage(): string
    {
        $message = preg_replace([
            '/^Anda mendapat tugas baru:\s*/i',
            '/^Anda menerima (?:pesan|surat):\s*/i',
            '/^Ada pesan baru pada tugas:\s*/i',
        ], '', (string) $this->isi_notif);

        return trim((string) $message);
    }

    /**
     * Role-aware destination for this notification.
     *
     * Prefers the explicit related record, then the legacy task/message
     * columns, then a title fallback so old rows still navigate somewhere
     * sensible.
     */
    public function urlFor(User2 $user): string
    {
        $role = $this->roleKey($user);

        $related = $this->relatedUrl($user, $role);
        if ($related !== null) {
            return $related;
        }

        if ($this->pesan_id_pesan) {
            return $this->pesanUrl($role, (string) $this->pesan_id_pesan);
        }

        if ($this->tugas_id_tugas) {
            return $this->tugasUrl($role, (string) $this->tugas_id_tugas);
        }

        return $this->titleUrl($user, $role);
    }

    private function roleKey(User2 $user): string
    {
        if ($user->isDirektur()) {
            return 'direktur';
        }

        if ($user->hasRole('hrd')) {
            return 'hrd';
        }

        if ($user->hasRole('kadiv')) {
            return 'kadiv';
        }

        return 'staff';
    }

    private function relatedUrl(User2 $user, string $role): ?string
    {
        $id = $this->related_id ? (string) $this->related_id : null;

        return match ($this->related_type) {
            self::RELATED_TUGAS => $id ? $this->tugasUrl($role, $id) : null,
            self::RELATED_PESAN => $id ? $this->pesanUrl($role, $id) : null,
            self::RELATED_SURAT_IZIN => $this->suratIzinUrl($role),
            self::RELATED_BOOKING => $this->bookingUrl($role),
            self::RELATED_PERMINTAAN_DANA => $this->danaUrl($user, $role, $id),
            self::RELATED_PENERIMAAN_DANA => $this->penerimaanDanaUrl($user, $role),
            self::RELATED_LAPORAN_LR => $this->laporanUrl($user, $role),
            self::RELATED_PAGU_ANGGARAN => $this->paguUrl($user, $role),
            self::RELATED_SURAT_PERINGATAN => $this->suratPeringatanUrl($user, $role, $id),
            default => null,
        };
    }

    private function tugasUrl(string $role, ?string $id): string
    {
        return match ($role) {
            'direktur', 'kadiv' => $id
                ? route('kadiv.detailTugas.show', $id)
                : route('kadiv.tugas'),
            'staff' => $id ? route('tugas.detail', $id) : route('tugas'),
            default => route('hrd.dashboard'),
        };
    }

    private function pesanUrl(string $role, ?string $id): string
    {
        return match ($role) {
            'direktur', 'hrd' => $id ? route('hrd.pesan.show', $id) : route('hrd.pesan'),
            'kadiv' => $id ? route('kadiv.pesan.show', $id) : route('kadiv.pesan'),
            default => $id ? route('pesan.show', $id) : route('pesan'),
        };
    }

    private function suratIzinUrl(string $role): string
    {
        return match ($role) {
            'direktur', 'hrd' => route('hrd.suratIzin'),
            'kadiv' => route('kadiv.suratIzin'),
            default => route('staff.suratIzin'),
        };
    }

    private function bookingUrl(string $role): string
    {
        return match ($role) {
            'direktur', 'hrd' => route('hrd.suratBooking'),
            'kadiv' => route('kadiv.pesan'),
            default => route('pesan'),
        };
    }

    private function danaUrl(User2 $user, string $role, ?string $id): string
    {
        if ($role === 'direktur' || $user->isKadivFinance()) {
            return $id
                ? route('kadiv.keuangan.permintaan.show', $id)
                : route('kadiv.keuangan.permintaan');
        }

        if ($role === 'kadiv') {
            return route('kadiv.pengajuanDana.riwayat');
        }

        return $this->dashboardUrl($role);
    }

    private function penerimaanDanaUrl(User2 $user, string $role): string
    {
        if ($role === 'direktur' || $user->isKadivFinance()) {
            return route('kadiv.keuangan.manajemenDana', ['tab' => 'penerimaan']);
        }

        if ($user->isCindyFinanceStaff()) {
            return route('staff.penerimaanDana.riwayat');
        }

        if ($role === 'kadiv') {
            return route('kadiv.penerimaanDana.riwayat');
        }

        return $this->dashboardUrl($role);
    }

    private function laporanUrl(User2 $user, string $role): string
    {
        if ($role === 'direktur' || $user->isKadivFinance()) {
            return route('kadiv.keuangan.laporan');
        }

        return $role === 'kadiv'
            ? route('kadiv.laporanLabaRugi')
            : $this->dashboardUrl($role);
    }

    private function paguUrl(User2 $user, string $role): string
    {
        if ($role === 'direktur' || $user->isKadivFinance()) {
            return route('kadiv.keuangan.alokasi');
        }

        return $role === 'kadiv'
            ? route('kadiv.pengajuanDana')
            : $this->dashboardUrl($role);
    }

    private function suratPeringatanUrl(User2 $user, string $role, ?string $id): string
    {
        // Surat peringatan/Legal is not available on every deployment branch.
        if (! Route::has('hrd.suratPeringatan.index')) {
            return $this->dashboardUrl($role);
        }

        $isLegal = $user->karyawan !== null
            && method_exists($user->karyawan, 'isLegal')
            && $user->karyawan->isLegal();

        if ($role !== 'direktur' && $role !== 'hrd' && $isLegal && Route::has('legal.suratPeringatan.show')) {
            return $id
                ? route('legal.suratPeringatan.show', $id)
                : route('legal.suratPeringatan.index');
        }

        return route('hrd.suratPeringatan.index');
    }

    private function titleUrl(User2 $user, string $role): string
    {
        $title = strtolower((string) $this->judul_notifikasi);

        if (str_contains($title, 'ulang tahun')) {
            return $this->dashboardUrl($role);
        }

        if (str_contains($title, 'kontrak')) {
            return match ($role) {
                'hrd', 'direktur' => route('hrd.daftarKaryawan'),
                'kadiv' => route('kadiv.profile'),
                default => route('profile'),
            };
        }

        if (str_contains($title, 'pengingat kalender') || str_contains($title, 'catatan')) {
            return match ($role) {
                'hrd' => route('hrd.kalender'),
                'kadiv' => route('kadiv.kalender'),
                'direktur' => $this->dashboardUrl($role),
                default => route('kalender'),
            };
        }

        if (str_contains($title, 'pengingat tugas')) {
            return $this->tugasUrl($role, null);
        }

        if (str_contains($title, 'surat izin')) {
            return $this->suratIzinUrl($role);
        }

        if (str_contains($title, 'booking')) {
            return $this->bookingUrl($role);
        }

        if (str_contains($title, 'pagu anggaran')) {
            return $this->paguUrl($user, $role);
        }

        if (str_contains($title, 'laporan l/r') || str_contains($title, 'laporan laba')) {
            return $this->laporanUrl($user, $role);
        }

        if (str_contains($title, 'dana dicairkan')
            || str_contains($title, 'permintaan dana')
            || str_contains($title, 'pengajuan dana')) {
            return $this->danaUrl($user, $role, null);
        }

        if (str_contains($title, 'penerimaan dana')) {
            return $this->penerimaanDanaUrl($user, $role);
        }

        if (str_contains($title, 'surat peringatan') || str_starts_with($title, 'sp ')) {
            return $this->suratPeringatanUrl($user, $role, null);
        }

        if (str_contains($title, 'status kehadiran')) {
            $route = match ($role) {
                'hrd', 'direktur' => 'hrd.daftarKehadiran',
                'staff' => 'staff.kehadiran.index',
                default => null,
            };

            return $route !== null && Route::has($route)
                ? route($route)
                : $this->dashboardUrl($role);
        }

        if (str_contains($title, 'pesan') || str_contains($title, 'surat baru') || str_contains($title, 'chat')) {
            return $this->pesanUrl($role, null);
        }

        if (str_contains($title, 'tugas') || str_contains($title, 'revisi')) {
            return $this->tugasUrl($role, null);
        }

        return $this->dashboardUrl($role);
    }

    private function dashboardUrl(string $role): string
    {
        return match ($role) {
            'direktur' => route('direktur.dashboard'),
            'hrd' => route('hrd.dashboard'),
            'kadiv' => route('kadiv.dashboard'),
            default => route('dashboard'),
        };
    }
}
