<?php

namespace App\Support;

use App\Models\ContentAccount;
use App\Models\ContentEvent;
use App\Models\Divisi;
use App\Models\User2;
use Illuminate\Database\Eloquent\Collection;

class ContentCalendarAccess
{
    /** @var array<string, bool> */
    private static array $cache = [];

    /**
     * The content calendar is limited to the configured divisions.
     */
    public static function allows(?User2 $user): bool
    {
        if (! $user) {
            return false;
        }

        // Direktur/Direksi has company-wide access, including the shared
        // content calendar.
        if ($user->isDirektur()) {
            return true;
        }

        $divisionId = $user->karyawan?->divisi_id_divisi;

        if (! $divisionId) {
            return false;
        }

        $divisionId = (string) $divisionId;

        if (array_key_exists($divisionId, self::$cache)) {
            return self::$cache[$divisionId];
        }

        $configuredIds = array_map('strval', config('content_calendar.divisions.ids', []));

        if (in_array($divisionId, $configuredIds, true)) {
            return self::$cache[$divisionId] = true;
        }

        $division = Divisi::query()->find($divisionId, ['nama_divisi', 'kode_divisi']);

        if ($division === null) {
            return self::$cache[$divisionId] = false;
        }

        $configuredCodes = array_map(
            fn (string $value) => strtoupper(trim($value)),
            config('content_calendar.divisions.codes', [])
        );

        if (in_array(strtoupper(trim((string) $division->kode_divisi)), $configuredCodes, true)) {
            return self::$cache[$divisionId] = true;
        }

        $configuredNames = array_map(
            fn (string $value) => mb_strtolower(trim($value)),
            config('content_calendar.divisions.names', [])
        );

        return self::$cache[$divisionId] = in_array(mb_strtolower(trim((string) $division->nama_divisi)), $configuredNames, true);
    }

    /**
     * Markom users and company leadership may manage the shared calendar.
     */
    public static function canManage(?User2 $user): bool
    {
        if (! self::allows($user)) {
            return false;
        }

        if ($user->isDirektur()) {
            return true;
        }

        $karyawan = $user->karyawan;
        if ($karyawan === null) {
            return false;
        }

        $division = $karyawan->divisi;
        $code = strtoupper(trim((string) $division?->kode_divisi));
        $name = mb_strtolower(trim((string) $division?->nama_divisi));

        return $karyawan->isMarkom()
            || $code === 'MARKOM'
            || str_contains($name, 'markom');
    }

    /**
     * Markom users and company leadership may manage shared social media accounts.
     */
    public static function canManageAccounts(?User2 $user): bool
    {
        return self::canManage($user);
    }

    /**
     * Markom users and company leadership may manage shared content types and pillars.
     */
    public static function canManageOptions(?User2 $user): bool
    {
        return self::canManage($user);
    }

    /**
     * Every division allowed to open the calendar sees the shared content list.
     */
    public static function canSeeAllDivisions(?User2 $user): bool
    {
        return self::allows($user);
    }

    /**
     * Division ID that the user's calendar is scoped to, or null when they see all.
     */
    public static function scopedDivisionId(?User2 $user): ?string
    {
        if (self::canSeeAllDivisions($user)) {
            return null;
        }

        return $user?->karyawan?->divisi_id_divisi;
    }

    /**
     * Whether the user can view a specific content event.
     */
    public static function canViewEvent(?User2 $user, ContentEvent $event): bool
    {
        return self::allows($user);
    }

    /**
     * Divisions that are locked to a single content account.
     * Only Publikasi Buku and Publikasi Jurnal are scoped; other divisions keep full access.
     */
    public static function restrictedAccountSlug(?User2 $user): ?string
    {
        if (! $user || $user->isDirektur()) {
            return null;
        }

        $divisionId = $user->karyawan?->divisi_id_divisi;
        if (! $divisionId) {
            return null;
        }

        $division = $user->karyawan?->divisi
            ?? Divisi::query()->find($divisionId, ['kode_divisi', 'nama_divisi']);

        if ($division === null) {
            return null;
        }

        $code = strtoupper(trim((string) $division->kode_divisi));
        $name = mb_strtolower(trim((string) $division->nama_divisi));

        if ($code === 'PB' || str_contains($name, 'publikasi buku') || str_contains($name, 'penerbit buku')) {
            return 'penerbit-buku';
        }

        if ($code === 'PJ' || str_contains($name, 'publikasi jurnal')) {
            return 'publikasi-jurnal';
        }

        return null;
    }

    /**
     * Active content accounts visible to the given user.
     *
     * @return Collection<int, ContentAccount>
     */
    public static function accessibleAccounts(?User2 $user): Collection
    {
        $query = ContentAccount::query()->active()->ordered();
        $restrictedSlug = self::restrictedAccountSlug($user);

        if ($restrictedSlug !== null) {
            $query->where('slug', $restrictedSlug);
        }

        return $query->get();
    }

    /**
     * Resolve the active content account for the given user, enforcing division lock when applicable.
     */
    public static function resolveAccount(?User2 $user, ?string $slug): ?ContentAccount
    {
        $restrictedSlug = self::restrictedAccountSlug($user);

        if ($restrictedSlug !== null) {
            return ContentAccount::query()
                ->active()
                ->where('slug', $restrictedSlug)
                ->first();
        }

        return ContentAccount::resolve($slug);
    }

    /**
     * Clear the per-request cache (used by tests after changing fixtures).
     */
    public static function flush(): void
    {
        self::$cache = [];
    }
}
