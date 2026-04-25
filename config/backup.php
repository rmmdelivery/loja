<?php

return [
    'enabled' => env('BACKUP_ENABLED', false),
    'disk' => env('BACKUP_DISK', 'r2'),
    'path' => env('BACKUP_PATH', 'backups/database'),
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),
    'timeout_seconds' => (int) env('BACKUP_TIMEOUT_SECONDS', 600),
    'schedule' => env('BACKUP_SCHEDULE', 'everySixHours'),
];
