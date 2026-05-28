<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Feature Flags (BRD Enhancement v1.1 - Brownfield additive rollout)
    |--------------------------------------------------------------------------
    |
    | Setiap flag dapat di-toggle via .env tanpa redeploy. Default semua OFF
    | agar deploy code aman; aktifkan bertahap sesuai phase rollout di BRD §12.3.
    |
    */

    'features' => [
        'link_attachment'   => env('FEATURE_LINK_ATTACHMENT', true),
        'project_progress'  => env('FEATURE_PROJECT_PROGRESS', true),
        'manager_role'      => env('FEATURE_MANAGER_ROLE', true),
        'break_attendance'  => env('FEATURE_BREAK_ATTENDANCE', true),
        'geofence_enforce'  => env('FEATURE_GEOFENCE_ENFORCE', true),
    ],

    'attendance' => [
        // 'off'     → catat saja, tidak warning/block (legacy)
        // 'warning' → catat + notif supervisor (existing behaviour pre-BRD)
        // 'block'   → tolak request out-of-radius dengan HTTP 403
        'geofence_mode'      => env('GEOFENCE_MODE', 'block'),

        // Akurasi GPS minimum (meter). Lebih besar = tolak.
        'gps_accuracy_max_m' => (int) env('GPS_ACCURACY_MAX_M', 100),

        // Durasi istirahat
        'break_max_minutes'  => (int) env('BREAK_MAX_MINUTES', 60),
        'break_max_sessions' => (int) env('BREAK_MAX_SESSIONS', 1),
    ],

    'attachment' => [
        // Whitelist domain link (kosong = semua https diizinkan).
        // Contoh: ['drive.google.com','docs.google.com','dropbox.com']
        'link_domain_whitelist' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('LINK_DOMAIN_WHITELIST', ''))
        ))),

        // Boleh terima http:// (selain https://)?
        'allow_http' => (bool) env('LINK_ALLOW_HTTP', false),
    ],
];
