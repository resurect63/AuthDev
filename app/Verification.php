<?php

declare(strict_types=1);

final class Verification
{
    public function __construct(
        private PDO $db
    ) {
    }

    public function createToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $this->db->beginTransaction();

        try {
            $delete = $this->db->prepare(
                'DELETE FROM email_verification_tokens
                 WHERE user_id = :user_id'
            );

            $delete->execute(['user_id' => $userId]);

            $insert = $this->db->prepare(
                'INSERT INTO email_verification_tokens
                 (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, NOW() + INTERVAL \'30 minutes\')'
            );

            $insert->execute([
                'user_id' => $userId,
                'token_hash' => $tokenHash,
            ]);

            $this->db->commit();

            return $token;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function verify(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }

        $statement = $this->db->prepare(
            'SELECT id, user_id
             FROM email_verification_tokens
             WHERE token_hash = :token_hash
             AND expires_at > NOW()
             LIMIT 1'
        );

        $statement->execute([
            'token_hash' => hash('sha256', $token),
        ]);

        $record = $statement->fetch();

        if (!$record) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $update = $this->db->prepare(
                'UPDATE users
                 SET email_verified = TRUE,
                     updated_at = NOW()
                 WHERE id = :user_id'
            );

            $update->execute([
                'user_id' => $record['user_id'],
            ]);

            $delete = $this->db->prepare(
                'DELETE FROM email_verification_tokens
                 WHERE id = :id'
            );

            $delete->execute([
                'id' => $record['id'],
            ]);

            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}
