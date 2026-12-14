<?php

declare(strict_types=1);

define('APP_NAME', 'AuthDev');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development');
define('APP_URL', 'http://localhost/AuthDev');

date_default_timezone_set('UTC');

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
