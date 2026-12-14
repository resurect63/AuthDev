<?php

declare(strict_types=1);

final class Validator
{
    public static function username(string $username): bool
    {
        return (bool) preg_match(
            '/^[a-zA-Z0-9_]{3,24}$/',
            $username
        );
    }

    public static function email(string $email): bool
    {
        return filter_var(
            trim($email),
            FILTER_VALIDATE_EMAIL
        ) !== false;
    }

    public static function password(string $password): bool
    {
        return strlen($password) >= 8
            && strlen($password) <= 128
            && preg_match('/[A-Z]/', $password)
            && preg_match('/[a-z]/', $password)
            && preg_match('/[0-9]/', $password);
    }

    public static function required(string $value): bool
    {
        return trim($value) !== '';
    }
}
