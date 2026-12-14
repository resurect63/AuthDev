<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

if (Auth::check()) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
