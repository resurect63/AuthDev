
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

$autoload = AUTHDEV_BASE . '/vendor/autoload.php';

if (!is_file($autoload)) {
    throw new RuntimeException('Composer dependencies are missing. Run composer install.');
}

require_once $autoload;

$classes = [
    'Database',
    'Security',
    'Auth',
    'User',
    'Validator',
    'Role',
    'RateLimiter',
    'Verification',
    'PasswordReset',
    'Mailer',
    'Captcha',
];

foreach ($classes as $class) {
    $file = AUTHDEV_BASE . '/app/' . $class . '.php';

    if (!is_file($file)) {
        throw new RuntimeException('Missing application file: ' . $class . '.php');
    }

    require_once $file;
}

$db = Database::connect();

Auth::initialize($db);

$userModel = new User($db);
$rateLimiter = new RateLimiter($db);
$verification = new Verification($db);
$passwordReset = new PasswordReset($db);
$mailer = new Mailer();
$captcha = new Captcha();
