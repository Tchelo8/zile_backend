<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260428000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Agrandit la colonne type_piece de 20 à 30 caractères pour accueillir les nouveaux types de pièces';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE visiteur ALTER COLUMN type_piece TYPE VARCHAR(30)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE visiteur ALTER COLUMN type_piece TYPE VARCHAR(20)');
    }
}
