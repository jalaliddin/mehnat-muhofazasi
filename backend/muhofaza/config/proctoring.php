<?php

return [
    // Nazorat suratlari saqlanadigan kunlar soni (proctoring:prune shundan eskisini o'chiradi).
    'retention_days' => (int) env('PROCTORING_RETENTION_DAYS', 90),
];
