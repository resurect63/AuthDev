
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function apiResponse(
    int $status,
    array $data
): never {
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    apiResponse(405, [
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
}

$apiKey = getenv('AUTHDEV_API_KEY') ?: '';

if ($apiKey === '') {
    error_log('AuthDev API key is not configured.');

    apiResponse(503, [
        'success' => false,
        'message' => 'API service is not configured.'
    ]);
}

$providedKey = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

if (!preg_match('/^Bearer\s+(.+)$/i', $providedKey, $matches)) {
    apiResponse(401, [
        'success' => false,
        'message' => 'Unauthorized.'
    ]);
}

$clientKey = trim($matches[1]);

if (!hash_equals($apiKey, $clientKey)) {
    apiResponse(401, [
        'success' => false,
        'message' => 'Unauthorized.'
    ]);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (stripos($contentType, 'application/json') !== 0) {
    apiResponse(415, [
        'success' => false,
        'message' => 'Content-Type must be application/json.'
    ]);
}

$rawInput = file_get_contents('php://input');

if (!is_string($rawInput) || strlen($rawInput) > 4096) {
    apiResponse(400, [
        'success' => false,
        'message' => 'Invalid request.'
    ]);
}

$input = json_decode($rawInput, true);

if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) {
    apiResponse(400, [
        'success' => false,
        'message' => 'Invalid JSON.'
    ]);
}

$action = $input['action'] ?? '';

if ($action !== 'user') {
    apiResponse(400, [
        'success' => false,
        'message' => 'Unsupported action.'
    ]);
}

$userId = filter_var(
    $input['user_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId === false) {
    apiResponse(422, [
        'success' => false,
        'message' => 'A valid user_id is required.'
    ]);
}

try {
    $user = $userModel->findById((int) $userId);

    if (!$user) {
        apiResponse(404, [
            'success' => false,
            'message' => 'User not found.'
        ]);
    }

    apiResponse(200, [
        'success' => true,
        'data' => [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'email_verified' => (bool) $user['email_verified'],
            'created_at' => $user['created_at']
        ]
    ]);
} catch (Throwable $exception) {
    error_log('AuthDev API error: ' . $exception->getMessage());

    apiResponse(500, [
        'success' => false,
        'message' => 'Internal server error.'
    ]);
}
