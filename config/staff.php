<?php

return [
    // Staff are signed out after this many minutes without activity.
    'timeout_minutes' => (int) env('STAFF_TIMEOUT_MINUTES', 30),

    'min_password' => (int) env('STAFF_MIN_PASSWORD', 10),

    // Shared password of the seeded test accounts. Never set it on the live site.
    'seed_password' => env('SEED_PASSWORD'),
];
