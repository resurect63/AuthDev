<?php

declare(strict_types=1);

define('AUTHDEV_BASE', __DIR__);

require_once AUTHDEV_BASE . '/config/app.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('AUTHDEV_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_start();
}

require_once AUTHDEV_BASE . '/vendor/autoload.php';

require_once AUTHDEV_BASE . '/app/Database.php';
require_once AUTHDEV_BASE . '/app/Security.php';
require_once AUTHDEV_BASE . '/app/Auth.php';
require_once AUTHDEV_BASE . '/app/User.php';
require_once AUTHDEV_BASE . '/app/Validator.php';
require_once AUTHDEV_BASE . '/app/Role.php';
require_once AUTHDEV_BASE . '/app/RateLimiter.php';
require_once AUTHDEV_BASE . '/app/Verification.php';
require_once AUTHDEV_BASE . '/app/PasswordReset.php';
require_once AUTHDEV_BASE . '/app/Mailer.php';

$db = Database::connect();

$userModel = new User($db);
$rateLimiter = new RateLimiter($db);
$verification = new Verification($db);
$passwordReset = new PasswordReset($db);
$mailer = new Mailer();
