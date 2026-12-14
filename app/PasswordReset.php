<?php

declare(strict_types=1);

final class PasswordReset
{
    public function __construct(
        private PDO $db
    ) {
    }

    public function createToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));

        $this->db->beginTransaction();

        try {
            $delete = $this->db->prepare(
                'DELETE FROM password_reset_tokens
                 WHERE user_id = :user_id'
            );

            $delete->execute(['user_id' => $userId]);

            $insert = $this->db->prepare(
                'INSERT INTO password_reset_tokens
                 (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, NOW() + INTERVAL \'30 minutes\')'
            );

            $insert->execute([
                'user_id' => $userId,
                'token_hash' => hash('sha256', $token),
            ]);

            $this->db->commit();

            return $token;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function reset(string $token, string $newPassword): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }

        if (!Validator::password($newPassword)) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $query = $this->db->prepare(
                'SELECT id, user_id
                 FROM password_reset_tokens
                 WHERE token_hash = :token_hash
                 AND expires_at > NOW()
                 LIMIT 1
                 FOR UPDATE'
            );

            $query->execute([
                'token_hash' => hash('sha256', $token),
            ]);

            $record = $query->fetch();

            if (!$record) {
                $this->db->rollBack();
                return false;
            }

            $update = $this->db->prepare(
                'UPDATE users
                 SET password = :password,
                     updated_at = NOW()
                 WHERE id = :user_id'
            );

            $update->execute([
                'password' => Security::hashPassword($newPassword),
                'user_id' => $record['user_id'],
            ]);

            $delete = $this->db->prepare(
                'DELETE FROM password_reset_tokens
                 WHERE user_id = :user_id'
            );

            $delete->execute([
                'user_id' => $record['user_id'],
            ]);

            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}
