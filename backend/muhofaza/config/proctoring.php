<?php

return [
    // Nazorat suratlari saqlanadigan kunlar soni (proctoring:prune shundan eskisini o'chiradi).
    'retention_days' => (int) env('PROCTORING_RETENTION_DAYS', 90),

    // Bitta IP dan 10 daqiqada ruxsat etilgan noto'g'ri ID urinishlari (markazda hamma bitta NAT ortida).
    'access_ip_limit' => (int) env('PROCTORING_ACCESS_IP_LIMIT', 200),
];
