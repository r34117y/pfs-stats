<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Expiring, single-use password reset tokens (hashes only)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD password_reset_token_hash VARCHAR(64) DEFAULT NULL, ADD password_reset_expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_PASSWORD_RESET_TOKEN ON app_user (password_reset_token_hash)');
        $this->addSql("COMMENT ON COLUMN app_user.password_reset_expires_at IS '(DC2Type:datetime_immutable)'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user DROP password_reset_token_hash, DROP password_reset_expires_at');
    }
}
