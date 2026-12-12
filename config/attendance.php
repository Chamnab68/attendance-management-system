<?php

return [
    // QR/code rotates every N seconds (anti-proxy)
    'code_step' => (int) env('ATTENDANCE_CODE_STEP', 60),
    // Only allow check-in from these IP prefixes, e.g. "192.168.1.,10.0.". Empty = allow all.
    'allowed_ip_prefixes' => array_filter(array_map('trim', explode(',', env('ATTENDANCE_ALLOWED_IPS', '')))),
    // Bind one student account to one device
    'device_binding' => env('ATTENDANCE_DEVICE_BINDING', true),
    // Absence rate (%) that triggers a warning on dashboards
    'warn_below' => 80,
];
