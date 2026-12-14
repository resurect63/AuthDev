<?php

declare(strict_types=1);

final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user_id'])
            && is_numeric($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return self::check()
            ? (int) $_SESSION['user_id']
            : null;
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $userId;
        $_SESSION['authenticated_at'] = time();
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => 'Lax',
                ]
            );
        }

        session_destroy();
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            header('Location: /dashboard.php');
            exit;
        }
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            header('Location: /login.php');
            exit;
        }
    }
}
