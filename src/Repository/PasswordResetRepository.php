<?php

namespace App\Repository;

use Doctrine\DBAL\Connection;

final class PasswordResetRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function issue(int $userId, string $tokenHash): void
    {
        $this->connection->executeStatement(
            "UPDATE app_user SET password_reset_token_hash = :hash,
             password_reset_expires_at = CURRENT_TIMESTAMP + INTERVAL '30 minutes' WHERE id = :id",
            ['hash' => $tokenHash, 'id' => $userId],
        );
    }

    public function findUserId(string $tokenHash): ?int
    {
        $id = $this->connection->fetchOne(
            'SELECT id FROM app_user WHERE password_reset_token_hash = :hash AND password_reset_expires_at > CURRENT_TIMESTAMP',
            ['hash' => $tokenHash],
        );

        return false === $id ? null : (int) $id;
    }

    public function revoke(string $tokenHash): void
    {
        $this->connection->executeStatement(
            'UPDATE app_user SET password_reset_token_hash = NULL, password_reset_expires_at = NULL WHERE password_reset_token_hash = :hash',
            ['hash' => $tokenHash],
        );
    }

    public function consume(string $tokenHash, string $passwordHash): bool
    {
        // The conditional update claims the token and changes the password atomically,
        // including when two requests try to consume the same token concurrently.
        return 1 === $this->connection->executeStatement(
            'UPDATE app_user SET password = :password, requires_password_change = FALSE,
             password_reset_token_hash = NULL, password_reset_expires_at = NULL
             WHERE password_reset_token_hash = :hash AND password_reset_expires_at > CURRENT_TIMESTAMP',
            ['password' => $passwordHash, 'hash' => $tokenHash],
        );
    }
}
