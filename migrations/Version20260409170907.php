<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260409170907 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE piece_oubliee ADD recupere_par VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE piece_oubliee ADD tiers_nom VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE piece_oubliee ADD tiers_prenom VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE piece_oubliee ADD tiers_type_piece VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE piece_oubliee ADD tiers_numero_piece VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE piece_oubliee ADD procuration_filename VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE piece_oubliee DROP recupere_par');
        $this->addSql('ALTER TABLE piece_oubliee DROP tiers_nom');
        $this->addSql('ALTER TABLE piece_oubliee DROP tiers_prenom');
        $this->addSql('ALTER TABLE piece_oubliee DROP tiers_type_piece');
        $this->addSql('ALTER TABLE piece_oubliee DROP tiers_numero_piece');
        $this->addSql('ALTER TABLE piece_oubliee DROP procuration_filename');
    }
}
