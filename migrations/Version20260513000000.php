<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260513000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute la colonne is_deleted (soft delete) sur la table visite';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE visite ADD COLUMN is_deleted BOOLEAN NOT NULL DEFAULT FALSE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE visite DROP COLUMN is_deleted');
    }
}
