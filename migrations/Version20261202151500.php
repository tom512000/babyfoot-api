<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Tournois en poules : numéro de poule des équipes et des rencontres, origine des places de la phase finale.
 */
final class Version20261202151500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Poules et places réservées de la phase finale';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tournament_matches ADD group_number INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tournament_matches ADD source_a VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE tournament_matches ADD source_b VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE tournament_teams ADD group_number INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tournament_teams DROP group_number');
        $this->addSql('ALTER TABLE tournament_matches DROP group_number');
        $this->addSql('ALTER TABLE tournament_matches DROP source_a');
        $this->addSql('ALTER TABLE tournament_matches DROP source_b');
    }
}
