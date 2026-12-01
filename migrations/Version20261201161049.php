<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201161049 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE historique_etat_exemplaire (id INT AUTO_INCREMENT NOT NULL, ancien_etat VARCHAR(255) NOT NULL, nouvel_etat VARCHAR(255) NOT NULL, ancien_statut VARCHAR(255) NOT NULL, nouveau_statut VARCHAR(255) NOT NULL, motif VARCHAR(255) DEFAULT NULL, date_evenement DATETIME NOT NULL, exemplaire_id INT NOT NULL, INDEX IDX_2CEC7E455843AA21 (exemplaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE penalite (id INT AUTO_INCREMENT NOT NULL, montant NUMERIC(8, 2) NOT NULL, jours_retard INT NOT NULL, periode_debut DATETIME NOT NULL, periode_fin DATETIME NOT NULL, date_creation DATETIME NOT NULL, payee TINYINT NOT NULL, pret_id INT NOT NULL, adherent_id INT NOT NULL, UNIQUE INDEX UNIQ_C62D8C5D1B61704B (pret_id), INDEX IDX_C62D8C5D25F06C53 (adherent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transfert (id INT AUTO_INCREMENT NOT NULL, site_origine VARCHAR(255) NOT NULL, site_destination VARCHAR(255) NOT NULL, date_demande DATETIME NOT NULL, date_expedition DATETIME DEFAULT NULL, date_reception DATETIME DEFAULT NULL, statut VARCHAR(255) NOT NULL, exemplaire_id INT NOT NULL, INDEX IDX_1E4EACBB5843AA21 (exemplaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE historique_etat_exemplaire ADD CONSTRAINT FK_2CEC7E455843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE penalite ADD CONSTRAINT FK_C62D8C5D1B61704B FOREIGN KEY (pret_id) REFERENCES pret (id)');
        $this->addSql('ALTER TABLE penalite ADD CONSTRAINT FK_C62D8C5D25F06C53 FOREIGN KEY (adherent_id) REFERENCES adherent (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB5843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE adherent ADD actif TINYINT DEFAULT 1 NOT NULL, ADD date_expiration_abonnement DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE adherent CHANGE actif actif TINYINT NOT NULL');
        $this->addSql("ALTER TABLE exemplaire ADD statut VARCHAR(255) DEFAULT 'DISPONIBLE' NOT NULL");
        $this->addSql("UPDATE exemplaire e INNER JOIN pret p ON p.exemplaire_id = e.id AND p.statut = 'EN_COURS' SET e.statut = 'EMPRUNTE'");
        $this->addSql('ALTER TABLE exemplaire CHANGE statut statut VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE formule ADD max_renouvellements INT DEFAULT 2 NOT NULL');
        $this->addSql('ALTER TABLE formule CHANGE max_renouvellements max_renouvellements INT NOT NULL');
        $this->addSql('ALTER TABLE pret ADD nb_renouvellements INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE pret CHANGE nb_renouvellements nb_renouvellements INT NOT NULL');
        $this->addSql('ALTER TABLE reservation ADD date_annulation DATETIME DEFAULT NULL, ADD edition_id INT DEFAULT NULL, ADD exemplaire_attribue_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955FCBF2B26 FOREIGN KEY (exemplaire_attribue_id) REFERENCES exemplaire (id)');
        $this->addSql('CREATE INDEX IDX_42C8495574281A5E ON reservation (edition_id)');
        $this->addSql('CREATE INDEX IDX_42C84955FCBF2B26 ON reservation (exemplaire_attribue_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE historique_etat_exemplaire DROP FOREIGN KEY FK_2CEC7E455843AA21');
        $this->addSql('ALTER TABLE penalite DROP FOREIGN KEY FK_C62D8C5D1B61704B');
        $this->addSql('ALTER TABLE penalite DROP FOREIGN KEY FK_C62D8C5D25F06C53');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB5843AA21');
        $this->addSql('DROP TABLE historique_etat_exemplaire');
        $this->addSql('DROP TABLE penalite');
        $this->addSql('DROP TABLE transfert');
        $this->addSql('ALTER TABLE adherent DROP actif, DROP date_expiration_abonnement');
        $this->addSql('ALTER TABLE exemplaire DROP statut');
        $this->addSql('ALTER TABLE formule DROP max_renouvellements');
        $this->addSql('ALTER TABLE pret DROP nb_renouvellements');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495574281A5E');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955FCBF2B26');
        $this->addSql('DROP INDEX IDX_42C8495574281A5E ON reservation');
        $this->addSql('DROP INDEX IDX_42C84955FCBF2B26 ON reservation');
        $this->addSql('ALTER TABLE reservation DROP date_annulation, DROP edition_id, DROP exemplaire_attribue_id');
    }
}
