<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Tournois : tournois, équipes, participants, rencontres, et lien des manches vers leur rencontre.
 */
final class Version20261202135504 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tournois, équipes, participants, rencontres et manches de tournoi';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tournament_matches (id UUID NOT NULL, tournament_id UUID NOT NULL, team_a_id UUID DEFAULT NULL, team_b_id UUID DEFAULT NULL, winner_id UUID DEFAULT NULL, next_match_id UUID DEFAULT NULL, loser_next_match_id UUID DEFAULT NULL, stage VARCHAR(20) NOT NULL, round INT NOT NULL, position INT NOT NULL, next_slot VARCHAR(1) DEFAULT NULL, loser_next_slot VARCHAR(1) DEFAULT NULL, status VARCHAR(20) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_6D29EEB033D1A3E7 ON tournament_matches (tournament_id)');
        $this->addSql('CREATE INDEX IDX_6D29EEB0EA3FA723 ON tournament_matches (team_a_id)');
        $this->addSql('CREATE INDEX IDX_6D29EEB0F88A08CD ON tournament_matches (team_b_id)');
        $this->addSql('CREATE INDEX IDX_6D29EEB05DFCD4B8 ON tournament_matches (winner_id)');
        $this->addSql('CREATE INDEX IDX_6D29EEB012A4E038 ON tournament_matches (next_match_id)');
        $this->addSql('CREATE INDEX IDX_6D29EEB0F65A5886 ON tournament_matches (loser_next_match_id)');
        $this->addSql('COMMENT ON COLUMN tournament_matches.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_matches.tournament_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_matches.team_a_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_matches.team_b_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_matches.winner_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_matches.next_match_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_matches.loser_next_match_id IS \'(DC2Type:uuid)\'');
        $this->addSql('CREATE TABLE tournament_teams (id UUID NOT NULL, tournament_id UUID NOT NULL, name VARCHAR(120) NOT NULL, seed INT DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_5794B24133D1A3E7 ON tournament_teams (tournament_id)');
        $this->addSql('COMMENT ON COLUMN tournament_teams.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_teams.tournament_id IS \'(DC2Type:uuid)\'');
        $this->addSql('CREATE TABLE tournament_team_players (tournament_team_id UUID NOT NULL, player_id UUID NOT NULL, PRIMARY KEY(tournament_team_id, player_id))');
        $this->addSql('CREATE INDEX IDX_4FB54EC7426323A4 ON tournament_team_players (tournament_team_id)');
        $this->addSql('CREATE INDEX IDX_4FB54EC799E6F5DF ON tournament_team_players (player_id)');
        $this->addSql('COMMENT ON COLUMN tournament_team_players.tournament_team_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_team_players.player_id IS \'(DC2Type:uuid)\'');
        $this->addSql('CREATE TABLE tournaments (id UUID NOT NULL, mode_id UUID NOT NULL, regulation_id UUID DEFAULT NULL, winner_id UUID DEFAULT NULL, name VARCHAR(100) NOT NULL, description TEXT DEFAULT NULL, format VARCHAR(30) NOT NULL, team_formation VARCHAR(20) NOT NULL, counts_for_ranking BOOLEAN NOT NULL, best_of INT NOT NULL, third_place_match BOOLEAN NOT NULL, group_count INT DEFAULT NULL, qualifiers_per_group INT DEFAULT NULL, status VARCHAR(20) NOT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, started_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, finished_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_E4BCFAC377E5854A ON tournaments (mode_id)');
        $this->addSql('CREATE INDEX IDX_E4BCFAC3C4F35D83 ON tournaments (regulation_id)');
        $this->addSql('CREATE INDEX IDX_E4BCFAC35DFCD4B8 ON tournaments (winner_id)');
        $this->addSql('COMMENT ON COLUMN tournaments.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournaments.mode_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournaments.regulation_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournaments.winner_id IS \'(DC2Type:uuid)\'');
        $this->addSql('CREATE TABLE tournament_participants (tournament_id UUID NOT NULL, player_id UUID NOT NULL, PRIMARY KEY(tournament_id, player_id))');
        $this->addSql('CREATE INDEX IDX_E7EB0CC433D1A3E7 ON tournament_participants (tournament_id)');
        $this->addSql('CREATE INDEX IDX_E7EB0CC499E6F5DF ON tournament_participants (player_id)');
        $this->addSql('COMMENT ON COLUMN tournament_participants.tournament_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN tournament_participants.player_id IS \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE tournament_matches ADD CONSTRAINT FK_6D29EEB033D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournaments (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_matches ADD CONSTRAINT FK_6D29EEB0EA3FA723 FOREIGN KEY (team_a_id) REFERENCES tournament_teams (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_matches ADD CONSTRAINT FK_6D29EEB0F88A08CD FOREIGN KEY (team_b_id) REFERENCES tournament_teams (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_matches ADD CONSTRAINT FK_6D29EEB05DFCD4B8 FOREIGN KEY (winner_id) REFERENCES tournament_teams (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_matches ADD CONSTRAINT FK_6D29EEB012A4E038 FOREIGN KEY (next_match_id) REFERENCES tournament_matches (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_matches ADD CONSTRAINT FK_6D29EEB0F65A5886 FOREIGN KEY (loser_next_match_id) REFERENCES tournament_matches (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_teams ADD CONSTRAINT FK_5794B24133D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournaments (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_team_players ADD CONSTRAINT FK_4FB54EC7426323A4 FOREIGN KEY (tournament_team_id) REFERENCES tournament_teams (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_team_players ADD CONSTRAINT FK_4FB54EC799E6F5DF FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournaments ADD CONSTRAINT FK_E4BCFAC377E5854A FOREIGN KEY (mode_id) REFERENCES game_match_modes (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournaments ADD CONSTRAINT FK_E4BCFAC3C4F35D83 FOREIGN KEY (regulation_id) REFERENCES regulations (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournaments ADD CONSTRAINT FK_E4BCFAC35DFCD4B8 FOREIGN KEY (winner_id) REFERENCES tournament_teams (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_participants ADD CONSTRAINT FK_E7EB0CC433D1A3E7 FOREIGN KEY (tournament_id) REFERENCES tournaments (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tournament_participants ADD CONSTRAINT FK_E7EB0CC499E6F5DF FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE game_matches ADD tournament_match_id UUID DEFAULT NULL');
        $this->addSql('COMMENT ON COLUMN game_matches.tournament_match_id IS \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE game_matches ADD CONSTRAINT FK_93E46A95CA004A33 FOREIGN KEY (tournament_match_id) REFERENCES tournament_matches (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_93E46A95CA004A33 ON game_matches (tournament_match_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_matches DROP CONSTRAINT FK_93E46A95CA004A33');
        $this->addSql('ALTER TABLE tournament_matches DROP CONSTRAINT FK_6D29EEB033D1A3E7');
        $this->addSql('ALTER TABLE tournament_matches DROP CONSTRAINT FK_6D29EEB0EA3FA723');
        $this->addSql('ALTER TABLE tournament_matches DROP CONSTRAINT FK_6D29EEB0F88A08CD');
        $this->addSql('ALTER TABLE tournament_matches DROP CONSTRAINT FK_6D29EEB05DFCD4B8');
        $this->addSql('ALTER TABLE tournament_matches DROP CONSTRAINT FK_6D29EEB012A4E038');
        $this->addSql('ALTER TABLE tournament_matches DROP CONSTRAINT FK_6D29EEB0F65A5886');
        $this->addSql('ALTER TABLE tournament_teams DROP CONSTRAINT FK_5794B24133D1A3E7');
        $this->addSql('ALTER TABLE tournament_team_players DROP CONSTRAINT FK_4FB54EC7426323A4');
        $this->addSql('ALTER TABLE tournament_team_players DROP CONSTRAINT FK_4FB54EC799E6F5DF');
        $this->addSql('ALTER TABLE tournaments DROP CONSTRAINT FK_E4BCFAC377E5854A');
        $this->addSql('ALTER TABLE tournaments DROP CONSTRAINT FK_E4BCFAC3C4F35D83');
        $this->addSql('ALTER TABLE tournaments DROP CONSTRAINT FK_E4BCFAC35DFCD4B8');
        $this->addSql('ALTER TABLE tournament_participants DROP CONSTRAINT FK_E7EB0CC433D1A3E7');
        $this->addSql('ALTER TABLE tournament_participants DROP CONSTRAINT FK_E7EB0CC499E6F5DF');
        $this->addSql('DROP TABLE tournament_matches');
        $this->addSql('DROP TABLE tournament_teams');
        $this->addSql('DROP TABLE tournament_team_players');
        $this->addSql('DROP TABLE tournaments');
        $this->addSql('DROP TABLE tournament_participants');
        $this->addSql('DROP INDEX IDX_93E46A95CA004A33');
        $this->addSql('ALTER TABLE game_matches DROP tournament_match_id');
    }
}
