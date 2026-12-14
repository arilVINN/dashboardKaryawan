<?php

return [
    // Carbon dayOfWeekIso: 1 = Monday .. 7 = Sunday. Company works Mon–Sat.
    'workday_iso_days' => [1, 2, 3, 4, 5, 6],

    // Clock-in after this time is classified as late.
    'late_after' => '07:45',

    // Consecutive confirmed-alpha workdays that flag an SP candidate.
    'sp_threshold_days' => 3,
];
