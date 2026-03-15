<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250503184527 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE access_code (id UUID NOT NULL, code VARCHAR(20) NOT NULL, active BOOLEAN NOT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, edited_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_81CC569E77153098 ON access_code (code)');
        $this->addSql('CREATE TABLE files (id UUID NOT NULL, name VARCHAR(255) NOT NULL, file_path TEXT NOT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE game_match_modes (id UUID NOT NULL, image_id UUID DEFAULT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, total_player_number INTEGER NOT NULL, team_player_number INTEGER NOT NULL, win_points INTEGER NOT NULL, lose_points INTEGER NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3AA2428F3DA5256D ON game_match_modes (image_id)');
        $this->addSql('CREATE TABLE game_matches (id UUID NOT NULL, mode_id UUID NOT NULL, regulation_id UUID DEFAULT NULL, score_winners INTEGER NOT NULL, score_losers INTEGER NOT NULL, played_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_93E46A9577E5854A ON game_matches (mode_id)');
        $this->addSql('CREATE INDEX IDX_93E46A95C4F35D83 ON game_matches (regulation_id)');
        $this->addSql('CREATE TABLE game_match_player_winner (game_match_id UUID NOT NULL, player_id UUID NOT NULL, PRIMARY KEY(game_match_id, player_id))');
        $this->addSql('CREATE INDEX IDX_129E101881FA53F0 ON game_match_player_winner (game_match_id)');
        $this->addSql('CREATE INDEX IDX_129E101899E6F5DF ON game_match_player_winner (player_id)');
        $this->addSql('CREATE TABLE game_match_player_loser (game_match_id UUID NOT NULL, player_id UUID NOT NULL, PRIMARY KEY(game_match_id, player_id))');
        $this->addSql('CREATE INDEX IDX_6011AD6D81FA53F0 ON game_match_player_loser (game_match_id)');
        $this->addSql('CREATE INDEX IDX_6011AD6D99E6F5DF ON game_match_player_loser (player_id)');
        $this->addSql('CREATE TABLE player_stats (id UUID NOT NULL, player_id UUID DEFAULT NULL, mode_id UUID DEFAULT NULL, rank_id UUID DEFAULT NULL, current_points INTEGER NOT NULL, min_points INTEGER NOT NULL, max_points INTEGER NOT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, edited_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_E8351CEC99E6F5DF ON player_stats (player_id)');
        $this->addSql('CREATE INDEX IDX_E8351CEC77E5854A ON player_stats (mode_id)');
        $this->addSql('CREATE INDEX IDX_E8351CEC7616678F ON player_stats (rank_id)');
        $this->addSql('CREATE TABLE players (id UUID NOT NULL, avatar_id UUID DEFAULT NULL, first_name VARCHAR(255) DEFAULT NULL, last_name VARCHAR(255) DEFAULT NULL, nickname VARCHAR(255) DEFAULT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, edited_time TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_264E43A686383B10 ON players (avatar_id)');
        $this->addSql('CREATE TABLE ranks (id UUID NOT NULL, image_id UUID DEFAULT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, min_points INTEGER NOT NULL, max_points INTEGER NOT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, edited_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CBE6A0143DA5256D ON ranks (image_id)');
        $this->addSql('CREATE TABLE regulations (id UUID NOT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, edited_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE regulation_rule (regulation_id UUID NOT NULL, rule_id UUID NOT NULL, PRIMARY KEY(regulation_id, rule_id))');
        $this->addSql('CREATE INDEX IDX_2AC19868C4F35D83 ON regulation_rule (regulation_id)');
        $this->addSql('CREATE INDEX IDX_2AC19868744E0351 ON regulation_rule (rule_id)');
        $this->addSql('CREATE TABLE rules (id UUID NOT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, is_allowed BOOLEAN NOT NULL DEFAULT false, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, edited_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('ALTER TABLE game_match_modes ADD CONSTRAINT FK_3AA2428F3DA5256D FOREIGN KEY (image_id) REFERENCES files (id)');
        $this->addSql('ALTER TABLE game_matches ADD CONSTRAINT FK_93E46A9577E5854A FOREIGN KEY (mode_id) REFERENCES game_match_modes (id)');
        $this->addSql('ALTER TABLE game_matches ADD CONSTRAINT FK_93E46A95C4F35D83 FOREIGN KEY (regulation_id) REFERENCES regulations (id)');
        $this->addSql('ALTER TABLE game_match_player_winner ADD CONSTRAINT FK_129E101881FA53F0 FOREIGN KEY (game_match_id) REFERENCES game_matches (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_match_player_winner ADD CONSTRAINT FK_129E101899E6F5DF FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_match_player_loser ADD CONSTRAINT FK_6011AD6D81FA53F0 FOREIGN KEY (game_match_id) REFERENCES game_matches (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_match_player_loser ADD CONSTRAINT FK_6011AD6D99E6F5DF FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC99E6F5DF FOREIGN KEY (player_id) REFERENCES players (id)');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC77E5854A FOREIGN KEY (mode_id) REFERENCES game_match_modes (id)');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC7616678F FOREIGN KEY (rank_id) REFERENCES ranks (id)');
        $this->addSql('ALTER TABLE players ADD CONSTRAINT FK_264E43A686383B10 FOREIGN KEY (avatar_id) REFERENCES files (id)');
        $this->addSql('ALTER TABLE ranks ADD CONSTRAINT FK_CBE6A0143DA5256D FOREIGN KEY (image_id) REFERENCES files (id)');
        $this->addSql('ALTER TABLE regulation_rule ADD CONSTRAINT FK_2AC19868C4F35D83 FOREIGN KEY (regulation_id) REFERENCES regulations (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE regulation_rule ADD CONSTRAINT FK_2AC19868744E0351 FOREIGN KEY (rule_id) REFERENCES rules (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game_match_modes DROP CONSTRAINT FK_3AA2428F3DA5256D');
        $this->addSql('ALTER TABLE game_matches DROP CONSTRAINT FK_93E46A9577E5854A');
        $this->addSql('ALTER TABLE game_matches DROP CONSTRAINT FK_93E46A95C4F35D83');
        $this->addSql('ALTER TABLE game_match_player_winner DROP CONSTRAINT FK_129E101881FA53F0');
        $this->addSql('ALTER TABLE game_match_player_winner DROP CONSTRAINT FK_129E101899E6F5DF');
        $this->addSql('ALTER TABLE game_match_player_loser DROP CONSTRAINT FK_6011AD6D81FA53F0');
        $this->addSql('ALTER TABLE game_match_player_loser DROP CONSTRAINT FK_6011AD6D99E6F5DF');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC99E6F5DF');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC77E5854A');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC7616678F');
        $this->addSql('ALTER TABLE players DROP CONSTRAINT FK_264E43A686383B10');
        $this->addSql('ALTER TABLE ranks DROP CONSTRAINT FK_CBE6A0143DA5256D');
        $this->addSql('ALTER TABLE regulation_rule DROP CONSTRAINT FK_2AC19868C4F35D83');
        $this->addSql('ALTER TABLE regulation_rule DROP CONSTRAINT FK_2AC19868744E0351');
        $this->addSql('DROP TABLE access_code');
        $this->addSql('DROP TABLE files');
        $this->addSql('DROP TABLE game_match_modes');
        $this->addSql('DROP TABLE game_matches');
        $this->addSql('DROP TABLE game_match_player_winner');
        $this->addSql('DROP TABLE game_match_player_loser');
        $this->addSql('DROP TABLE player_stats');
        $this->addSql('DROP TABLE players');
        $this->addSql('DROP TABLE ranks');
        $this->addSql('DROP TABLE regulations');
        $this->addSql('DROP TABLE regulation_rule');
        $this->addSql('DROP TABLE rules');
    }
}
