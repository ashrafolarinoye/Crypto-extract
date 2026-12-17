<?php

/**
 * Snapshot the process environment into .env.
 *
 * php artisan serve only forwards $_ENV to the web process. On Pxxl that
 * array is empty, so the site boots without APP_KEY and every page is a 500.
 * The preview server reads this file as a fallback.
 */
$keys = [
    'APP_NAME', 'APP_ENV', 'APP_KEY', 'APP_DEBUG', 'APP_URL',
    'APP_LOCALE', 'APP_FALLBACK_LOCALE', 'LOG_CHANNEL', 'LOG_LEVEL',
    'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'DB_SSLMODE',
    'SESSION_DRIVER', 'SESSION_LIFETIME', 'CACHE_STORE', 'QUEUE_CONNECTION', 'FILESYSTEM_DISK',
    'NEWSROOM_TIMEZONE', 'MONIERATE_API_KEY', 'MONIERATE_CACHE_SECONDS', 'MARKET_COINGECKO_FILL',
    'MAIL_MAILER',
];

$root = dirname(__DIR__);
$lines = [];

foreach ($keys as $key) {
    $value = getenv($key);
    if ($value === false || $value === '') {
        continue;
    }

    $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    $lines[] = $key.'="'.$escaped.'"';
}

file_put_contents($root.'/.env', implode("\n", $lines)."\n");
