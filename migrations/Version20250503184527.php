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
        $this->addSql(<<<'SQL'
            CREATE TABLE access_code (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), code VARCHAR(20) NOT NULL, active TINYINT(1) NOT NULL, created_date DATETIME NOT NULL, edited_date DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_81CC569E77153098 (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE files (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), name VARCHAR(255) NOT NULL, file_path LONGTEXT NOT NULL, created_date DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE game_match_modes (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), image_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:uuid)', name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, total_player_number INT NOT NULL, team_player_number INT NOT NULL, win_points INT NOT NULL, lose_points INT NOT NULL, UNIQUE INDEX UNIQ_3AA2428F3DA5256D (image_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE game_matches (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), mode_id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)', regulation_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:uuid)', score_winners INT NOT NULL, score_losers INT NOT NULL, played_date DATETIME DEFAULT NULL, INDEX IDX_93E46A9577E5854A (mode_id), INDEX IDX_93E46A95C4F35D83 (regulation_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE game_match_player_winner (game_match_id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)', player_id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)', INDEX IDX_129E101881FA53F0 (game_match_id), INDEX IDX_129E101899E6F5DF (player_id), PRIMARY KEY(game_match_id, player_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE game_match_player_loser (game_match_id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)', player_id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)', INDEX IDX_6011AD6D81FA53F0 (game_match_id), INDEX IDX_6011AD6D99E6F5DF (player_id), PRIMARY KEY(game_match_id, player_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE player_stats (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), player_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:uuid)', mode_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:uuid)', rank_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:uuid)', current_points INT NOT NULL, min_points INT NOT NULL, max_points INT NOT NULL, created_date DATETIME NOT NULL, edited_date DATETIME DEFAULT NULL, INDEX IDX_E8351CEC99E6F5DF (player_id), INDEX IDX_E8351CEC77E5854A (mode_id), INDEX IDX_E8351CEC7616678F (rank_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE players (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), avatar_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:uuid)', first_name VARCHAR(255) DEFAULT NULL, last_name VARCHAR(255) DEFAULT NULL, nickname VARCHAR(255) DEFAULT NULL, created_date DATETIME NOT NULL, edited_time DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_264E43A686383B10 (avatar_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE ranks (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), image_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:uuid)', name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, min_points INT NOT NULL, max_points INT NOT NULL, created_date DATETIME NOT NULL, edited_date DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_CBE6A0143DA5256D (image_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE regulations (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, created_date DATETIME NOT NULL, edited_date DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE regulation_rule (regulation_id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)', rule_id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)', INDEX IDX_2AC19868C4F35D83 (regulation_id), INDEX IDX_2AC19868744E0351 (rule_id), PRIMARY KEY(regulation_id, rule_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE rules (id CHAR(36) NOT NULL COMMENT '(DC2Type:uuid)' DEFAULT (UUID()), name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, is_allowed TINYINT(1) DEFAULT 0 NOT NULL, created_date DATETIME NOT NULL, edited_date DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_modes ADD CONSTRAINT FK_3AA2428F3DA5256D FOREIGN KEY (image_id) REFERENCES files (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_matches ADD CONSTRAINT FK_93E46A9577E5854A FOREIGN KEY (mode_id) REFERENCES game_match_modes (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_matches ADD CONSTRAINT FK_93E46A95C4F35D83 FOREIGN KEY (regulation_id) REFERENCES regulations (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_winner ADD CONSTRAINT FK_129E101881FA53F0 FOREIGN KEY (game_match_id) REFERENCES game_matches (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_winner ADD CONSTRAINT FK_129E101899E6F5DF FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_loser ADD CONSTRAINT FK_6011AD6D81FA53F0 FOREIGN KEY (game_match_id) REFERENCES game_matches (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_loser ADD CONSTRAINT FK_6011AD6D99E6F5DF FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC99E6F5DF FOREIGN KEY (player_id) REFERENCES players (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC77E5854A FOREIGN KEY (mode_id) REFERENCES game_match_modes (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC7616678F FOREIGN KEY (rank_id) REFERENCES ranks (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE players ADD CONSTRAINT FK_264E43A686383B10 FOREIGN KEY (avatar_id) REFERENCES files (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE ranks ADD CONSTRAINT FK_CBE6A0143DA5256D FOREIGN KEY (image_id) REFERENCES files (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE regulation_rule ADD CONSTRAINT FK_2AC19868C4F35D83 FOREIGN KEY (regulation_id) REFERENCES regulations (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE regulation_rule ADD CONSTRAINT FK_2AC19868744E0351 FOREIGN KEY (rule_id) REFERENCES rules (id) ON DELETE CASCADE
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_modes DROP FOREIGN KEY FK_3AA2428F3DA5256D
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_matches DROP FOREIGN KEY FK_93E46A9577E5854A
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_matches DROP FOREIGN KEY FK_93E46A95C4F35D83
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_winner DROP FOREIGN KEY FK_129E101881FA53F0
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_winner DROP FOREIGN KEY FK_129E101899E6F5DF
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_loser DROP FOREIGN KEY FK_6011AD6D81FA53F0
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE game_match_player_loser DROP FOREIGN KEY FK_6011AD6D99E6F5DF
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE player_stats DROP FOREIGN KEY FK_E8351CEC99E6F5DF
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE player_stats DROP FOREIGN KEY FK_E8351CEC77E5854A
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE player_stats DROP FOREIGN KEY FK_E8351CEC7616678F
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE players DROP FOREIGN KEY FK_264E43A686383B10
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE ranks DROP FOREIGN KEY FK_CBE6A0143DA5256D
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE regulation_rule DROP FOREIGN KEY FK_2AC19868C4F35D83
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE regulation_rule DROP FOREIGN KEY FK_2AC19868744E0351
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE access_code
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE files
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE game_match_modes
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE game_matches
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE game_match_player_winner
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE game_match_player_loser
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE player_stats
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE players
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE ranks
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE regulations
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE regulation_rule
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE rules
        SQL);
    }
}
