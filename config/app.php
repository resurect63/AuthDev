
<?php

declare(strict_types=1);

define('APP_NAME', 'AuthDev');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'development');

define(
    'APP_URL',
    rtrim(getenv('APP_URL') ?: 'http://localhost/AuthDev/public', '/')
);

date_default_timezone_set('UTC');

$isProduction = APP_ENV === 'production';

ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', '1');

if (!$isProduction) {
    error_reporting(E_ALL);
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}
