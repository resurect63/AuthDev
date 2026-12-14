<?php

declare(strict_types=1);

final class Security
{
    public static function token(): string
    {
        if (empty($_SESSION['_token'])) {
            $_SESSION['_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_token'];
    }

    public static function verifyToken(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['_token'])
            && hash_equals($_SESSION['_token'], $token);
    }

    public static function regenerateSession(): void
    {
        session_regenerate_id(true);
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(
        string $password,
        string $hash
    ): bool {
        return password_verify($password, $hash);
    }
}
