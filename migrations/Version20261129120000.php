<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Sécurité + logique métier :
 * - comptes admin (users) ;
 * - codes d'accès hachés (les anciens codes en clair sont supprimés : recréez-les avec app:access-code:create) ;
 * - archivage des joueurs, traçabilité des matchs (created_date / created_by), date de match obligatoire ;
 * - stats : victoires/défaites, une seule ligne par joueur et par mode, clés étrangères en cascade / SET NULL.
 *
 * Après migration : php bin/console app:stats:recompute
 */
final class Version20261129120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Admins, codes d\'accès hachés, archivage joueurs, traçabilité matchs, stats victoires/défaites et contraintes';
    }

    public function up(Schema $schema): void
    {
        // Admins
        $this->addSql('CREATE TABLE users (id UUID NOT NULL, username VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, created_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_users_username ON users (username)');
        $this->addSql('COMMENT ON COLUMN users.id IS \'(DC2Type:uuid)\'');

        // Codes d'accès : on ne peut pas hacher les anciens codes sans APP_SECRET, ils sont donc supprimés.
        $this->addSql('DELETE FROM access_code');
        $this->addSql('DROP INDEX uniq_81cc569e77153098');
        $this->addSql('ALTER TABLE access_code DROP code');
        $this->addSql('ALTER TABLE access_code ADD label VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE access_code ADD code_hash VARCHAR(64) NOT NULL');
        $this->addSql('ALTER TABLE access_code ADD expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE access_code ADD last_used_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_access_code_code_hash ON access_code (code_hash)');

        // Matchs : date obligatoire, traçabilité, règlement supprimable sans casser l'historique.
        $this->addSql('UPDATE game_matches SET played_date = NOW() WHERE played_date IS NULL');
        $this->addSql('ALTER TABLE game_matches ALTER played_date SET NOT NULL');
        $this->addSql('ALTER TABLE game_matches ADD created_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('UPDATE game_matches SET created_date = played_date');
        $this->addSql('ALTER TABLE game_matches ALTER created_date SET NOT NULL');
        $this->addSql('ALTER TABLE game_matches ADD created_by VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE game_matches DROP CONSTRAINT FK_93E46A95C4F35D83');
        $this->addSql('ALTER TABLE game_matches ADD CONSTRAINT FK_93E46A95C4F35D83 FOREIGN KEY (regulation_id) REFERENCES regulations (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        // Images : supprimer un fichier ne supprime plus le joueur / mode / rang.
        $this->addSql('ALTER TABLE players DROP CONSTRAINT FK_264E43A686383B10');
        $this->addSql('ALTER TABLE players ADD CONSTRAINT FK_264E43A686383B10 FOREIGN KEY (avatar_id) REFERENCES files (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE game_match_modes DROP CONSTRAINT FK_3AA2428F3DA5256D');
        $this->addSql('ALTER TABLE game_match_modes ADD CONSTRAINT FK_3AA2428F3DA5256D FOREIGN KEY (image_id) REFERENCES files (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE ranks DROP CONSTRAINT FK_CBE6A0143DA5256D');
        $this->addSql('ALTER TABLE ranks ADD CONSTRAINT FK_CBE6A0143DA5256D FOREIGN KEY (image_id) REFERENCES files (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        // Joueurs : archivage.
        $this->addSql('ALTER TABLE players ADD archived BOOLEAN DEFAULT false NOT NULL');

        // Stats : nettoyage (lignes orphelines, doublons) avant les nouvelles contraintes ; valeurs recalculées ensuite.
        $this->addSql('DELETE FROM player_stats WHERE player_id IS NULL OR mode_id IS NULL');
        $this->addSql('DELETE FROM player_stats a USING player_stats b WHERE a.player_id = b.player_id AND a.mode_id = b.mode_id AND a.id::text > b.id::text');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC7616678F');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC77E5854A');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC99E6F5DF');
        $this->addSql('ALTER TABLE player_stats ADD wins INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE player_stats ADD losses INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE player_stats ALTER player_id SET NOT NULL');
        $this->addSql('ALTER TABLE player_stats ALTER mode_id SET NOT NULL');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC7616678F FOREIGN KEY (rank_id) REFERENCES ranks (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC77E5854A FOREIGN KEY (mode_id) REFERENCES game_match_modes (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC99E6F5DF FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE UNIQUE INDEX uniq_player_stats_player_mode ON player_stats (player_id, mode_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_player_stats_player_mode');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC7616678F');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC77E5854A');
        $this->addSql('ALTER TABLE player_stats DROP CONSTRAINT FK_E8351CEC99E6F5DF');
        $this->addSql('ALTER TABLE player_stats DROP wins');
        $this->addSql('ALTER TABLE player_stats DROP losses');
        $this->addSql('ALTER TABLE player_stats ALTER player_id DROP NOT NULL');
        $this->addSql('ALTER TABLE player_stats ALTER mode_id DROP NOT NULL');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC7616678F FOREIGN KEY (rank_id) REFERENCES ranks (id)');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC77E5854A FOREIGN KEY (mode_id) REFERENCES game_match_modes (id)');
        $this->addSql('ALTER TABLE player_stats ADD CONSTRAINT FK_E8351CEC99E6F5DF FOREIGN KEY (player_id) REFERENCES players (id)');

        $this->addSql('ALTER TABLE players DROP archived');
        $this->addSql('ALTER TABLE players DROP CONSTRAINT FK_264E43A686383B10');
        $this->addSql('ALTER TABLE players ADD CONSTRAINT FK_264E43A686383B10 FOREIGN KEY (avatar_id) REFERENCES files (id)');
        $this->addSql('ALTER TABLE game_match_modes DROP CONSTRAINT FK_3AA2428F3DA5256D');
        $this->addSql('ALTER TABLE game_match_modes ADD CONSTRAINT FK_3AA2428F3DA5256D FOREIGN KEY (image_id) REFERENCES files (id)');
        $this->addSql('ALTER TABLE ranks DROP CONSTRAINT FK_CBE6A0143DA5256D');
        $this->addSql('ALTER TABLE ranks ADD CONSTRAINT FK_CBE6A0143DA5256D FOREIGN KEY (image_id) REFERENCES files (id)');

        $this->addSql('ALTER TABLE game_matches DROP CONSTRAINT FK_93E46A95C4F35D83');
        $this->addSql('ALTER TABLE game_matches ADD CONSTRAINT FK_93E46A95C4F35D83 FOREIGN KEY (regulation_id) REFERENCES regulations (id)');
        $this->addSql('ALTER TABLE game_matches DROP created_date');
        $this->addSql('ALTER TABLE game_matches DROP created_by');
        $this->addSql('ALTER TABLE game_matches ALTER played_date DROP NOT NULL');

        $this->addSql('DELETE FROM access_code');
        $this->addSql('DROP INDEX uniq_access_code_code_hash');
        $this->addSql('ALTER TABLE access_code DROP label');
        $this->addSql('ALTER TABLE access_code DROP code_hash');
        $this->addSql('ALTER TABLE access_code DROP expires_at');
        $this->addSql('ALTER TABLE access_code DROP last_used_at');
        $this->addSql('ALTER TABLE access_code ADD code VARCHAR(20) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_81cc569e77153098 ON access_code (code)');

        $this->addSql('DROP TABLE users');
    }
}
