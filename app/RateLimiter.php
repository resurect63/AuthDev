<?php

declare(strict_types=1);

final class RateLimiter
{
    public function __construct(
        private PDO $db
    ) {
    }

    public function tooManyAttempts(
        string $key,
        int $maxAttempts,
        int $decaySeconds
    ): bool {
        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM rate_limits
             WHERE rate_key = :rate_key
             AND created_at > NOW() - (:decay * INTERVAL \'1 second\')'
        );

        $statement->execute([
            'rate_key' => hash('sha256', $key),
            'decay' => $decaySeconds,
        ]);

        return (int) $statement->fetchColumn() >= $maxAttempts;
    }

    public function hit(string $key): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO rate_limits (rate_key)
             VALUES (:rate_key)'
        );

        $statement->execute([
            'rate_key' => hash('sha256', $key),
        ]);
    }

    public function clear(string $key): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM rate_limits WHERE rate_key = :rate_key'
        );

        $statement->execute([
            'rate_key' => hash('sha256', $key),
        ]);
    }
}
