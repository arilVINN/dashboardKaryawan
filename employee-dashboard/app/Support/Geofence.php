<?php

namespace App\Support;

class Geofence
{
    /**
     * Distance in meters from the configured office point, or null when the
     * office location or the punch coordinates are unavailable.
     */
    public static function distanceMeters(?float $latitude, ?float $longitude): ?int
    {
        $officeLat = config('attendance.geofence.latitude');
        $officeLng = config('attendance.geofence.longitude');

        if ($latitude === null || $longitude === null || $officeLat === null || $officeLng === null) {
            return null;
        }

        $earthRadius = 6371000;
        $lat1 = deg2rad((float) $officeLat);
        $lat2 = deg2rad($latitude);
        $deltaLat = deg2rad($latitude - (float) $officeLat);
        $deltaLng = deg2rad($longitude - (float) $officeLng);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLng / 2) ** 2;

        return (int) round(2 * $earthRadius * asin(min(1, sqrt($a))));
    }

    public static function isOutside(?int $distanceMeters): bool
    {
        if ($distanceMeters === null) {
            return false;
        }

        return $distanceMeters > (int) config('attendance.geofence.radius_m', 100);
    }
}
