<?php

return [
    // Carbon dayOfWeekIso: 1 = Monday .. 7 = Sunday. Company works Mon–Sat.
    'workday_iso_days' => [1, 2, 3, 4, 5, 6],

    // Clock-in after this time is classified as late.
    'late_after' => '07:45',

    // Consecutive confirmed-alpha workdays that flag an SP candidate.
    'sp_threshold_days' => 3,

    // Office geofence for in-app (independent) punches. Punches outside the
    // radius are recorded and flagged ("di luar area") — never rejected in
    // 'warn' mode. Set the office coordinates via env; distance stays null
    // until they are configured.
    'geofence' => [
        'latitude' => env('ATTENDANCE_OFFICE_LAT'),
        'longitude' => env('ATTENDANCE_OFFICE_LNG'),
        'radius_m' => (int) env('ATTENDANCE_OFFICE_RADIUS_M', 100),
        'mode' => env('ATTENDANCE_GEOFENCE_MODE', 'warn'),
    ],
];
