<?php

declare(strict_types=1);

final class User
{
    public function __construct(
        private PDO $db
    ) {
    }

    public function findById(int $id): ?array
    {
        $query = $this->db->prepare(
            'SELECT id, username, email, role, email_verified, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $query->execute(['id' => $id]);

        return $query->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $query = $this->db->prepare(
            'SELECT * FROM users WHERE email = :email LIMIT 1'
        );

        $query->execute(['email' => mb_strtolower(trim($email))]);

        return $query->fetch() ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $query = $this->db->prepare(
            'SELECT id, username, email, role
             FROM users
             WHERE username = :username
             LIMIT 1'
        );

        $query->execute(['username' => trim($username)]);

        return $query->fetch() ?: null;
    }

    public function create(
        string $username,
        string $email,
        string $passwordHash
    ): int {
        $query = $this->db->prepare(
            'INSERT INTO users (username, email, password)
             VALUES (:username, :email, :password)
             RETURNING id'
        );

        $query->execute([
            'username' => trim($username),
            'email' => mb_strtolower(trim($email)),
            'password' => $passwordHash,
        ]);

        return (int) $query->fetchColumn();
    }
}
