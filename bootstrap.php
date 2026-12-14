<?php

declare(strict_types=1);

define('AUTHDEV_BASE', __DIR__);

require_once AUTHDEV_BASE . '/config/app.php';

require_once AUTHDEV_BASE . '/app/Database.php';
require_once AUTHDEV_BASE . '/app/Security.php';
require_once AUTHDEV_BASE . '/app/Auth.php';
require_once AUTHDEV_BASE . '/app/User.php';
require_once AUTHDEV_BASE . '/app/Validator.php';
require_once AUTHDEV_BASE . '/app/Role.php';

$db = Database::connect();

$userModel = new User($db);
