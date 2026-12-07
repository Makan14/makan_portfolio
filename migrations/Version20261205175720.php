<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Crée les tables du portfolio : projets, compétences, messages et compte.
 */
final class Version20261205175720 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création des tables projet, competence, message_contact et utilisateur.';
    }

    public function up(Schema $schema): void
    {
        // Création des quatre tables métier.
        $this->addSql('CREATE TABLE competence (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(120) NOT NULL, slug VARCHAR(160) NOT NULL, description LONGTEXT NOT NULL, technologies JSON NOT NULL, position INT NOT NULL, date_creation DATETIME NOT NULL, UNIQUE INDEX uniq_competence_slug (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE message_contact (id INT AUTO_INCREMENT NOT NULL, entreprise VARCHAR(120) DEFAULT NULL, email VARCHAR(180) NOT NULL, telephone VARCHAR(30) DEFAULT NULL, objet VARCHAR(160) NOT NULL, message LONGTEXT NOT NULL, reference VARCHAR(32) NOT NULL, lu TINYINT NOT NULL, email_envoye TINYINT NOT NULL, date_envoi DATETIME NOT NULL, UNIQUE INDEX UNIQ_DCEADC34AEA34913 (reference), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE projet (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, description LONGTEXT NOT NULL, categorie VARCHAR(40) NOT NULL, lien VARCHAR(255) DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, position INT NOT NULL, publie TINYINT NOT NULL, date_creation DATETIME NOT NULL, date_modification DATETIME NOT NULL, UNIQUE INDEX uniq_projet_slug (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, date_inscription DATETIME NOT NULL, UNIQUE INDEX uniq_utilisateur_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // Retour arrière : suppression des tables.
        $this->addSql('DROP TABLE competence');
        $this->addSql('DROP TABLE message_contact');
        $this->addSql('DROP TABLE projet');
        $this->addSql('DROP TABLE utilisateur');
    }
}
