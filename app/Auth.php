
<?php

declare(strict_types=1);

final class Auth
{
    private static ?PDO $db = null;

    public static function initialize(PDO $database): void
    {
        self::$db = $database;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id'])
            && filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT) !== false
            && (int) $_SESSION['user_id'] > 0;
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (!self::check() || !self::$db) {
            return null;
        }

        $statement = self::$db->prepare(
            'SELECT id, username, email, role, email_verified, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute(['id' => self::id()]);

        return $statement->fetch() ?: null;
    }

    public static function login(int $userId): void
    {
        if (!self::$db || $userId <= 0) {
            throw new RuntimeException('Authentication service is not initialized.');
        }

        $statement = self::$db->prepare(
            'SELECT id, email_verified
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();

        if (!$user || !(bool) $user['email_verified']) {
            throw new RuntimeException('Account is unavailable or not verified.');
        }

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['authenticated_at'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            http_response_code(401);
            exit('Authentication required.');
        }

        if (!self::refreshActivity()) {
            self::logout();
            http_response_code(401);
            exit('Your session has expired.');
        }

        if (!self::user()) {
            self::logout();
            http_response_code(401);
            exit('Account unavailable.');
        }
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            http_response_code(403);
            exit('You are already authenticated.');
        }
    }

    public static function refreshActivity(int $timeout = 1800): bool
    {
        if (!self::check()) {
            return false;
        }

        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);

        if ($lastActivity <= 0 || time() - $lastActivity > $timeout) {
            return false;
        }

        $_SESSION['last_activity'] = time();

        return true;
    }

    public static function hasRole(string $requiredRole): bool
    {
        $user = self::user();

        if (!$user || !class_exists(Role::class)) {
            return false;
        }

        return Role::hasPermission(
            (string) $user['role'],
            $requiredRole
        );
    }

    public static function requireRole(string $requiredRole): void
    {
        self::requireAuth();

        if (!self::hasRole($requiredRole)) {
            http_response_code(403);
            exit('Access denied.');
        }
    }
}
