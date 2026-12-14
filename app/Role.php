<?php

declare(strict_types=1);

final class Role
{
    public const USER = 'user';
    public const VIP = 'vip';
    public const MODERATOR = 'moderator';
    public const ADMIN = 'admin';
    public const OWNER = 'owner';

    private const HIERARCHY = [
        self::USER => 1,
        self::VIP => 2,
        self::MODERATOR => 3,
        self::ADMIN => 4,
        self::OWNER => 5,
    ];

    public static function level(string $role): int
    {
        return self::HIERARCHY[$role] ?? 0;
    }

    public static function hasPermission(
        string $role,
        string $requiredRole
    ): bool {
        return self::level($role) >= self::level($requiredRole);
    }

    public static function valid(string $role): bool
    {
        return isset(self::HIERARCHY[$role]);
    }
}
