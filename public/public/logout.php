<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (!Security::verifyToken($_POST['_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

Auth::logout();

header('Location: login.php?logged_out=1');
exit;
