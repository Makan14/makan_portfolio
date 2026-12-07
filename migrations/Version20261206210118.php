<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Remplace les icônes figées des compétences par une table de logos.
 *
 * La colonne JSON « technologies » est supprimée : chaque logo devient un
 * enregistrement à part entière, avec son fichier envoyé depuis l'espace privé
 * et son rattachement aux blocs de compétences.
 */
final class Version20261206210118 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création des tables logo et competence_logo, suppression de competence.technologies.';
    }

    public function up(Schema $schema): void
    {
        // Table des logos : nom affiché, fichier envoyé et ordre d'affichage.
        $this->addSql('CREATE TABLE logo (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(60) NOT NULL, fichier VARCHAR(255) DEFAULT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');

        // Table de liaison entre un bloc de compétences et ses logos.
        $this->addSql('CREATE TABLE competence_logo (competence_id INT NOT NULL, logo_id INT NOT NULL, INDEX IDX_A316900815761DAB (competence_id), INDEX IDX_A3169008F98F144A (logo_id), PRIMARY KEY (competence_id, logo_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE competence_logo ADD CONSTRAINT FK_A316900815761DAB FOREIGN KEY (competence_id) REFERENCES competence (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE competence_logo ADD CONSTRAINT FK_A3169008F98F144A FOREIGN KEY (logo_id) REFERENCES logo (id) ON DELETE CASCADE');

        // Les anciennes icônes codées en dur ne sont plus utilisées.
        $this->addSql('ALTER TABLE competence DROP technologies');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE competence ADD technologies JSON NOT NULL');
        $this->addSql('ALTER TABLE competence_logo DROP FOREIGN KEY FK_A316900815761DAB');
        $this->addSql('ALTER TABLE competence_logo DROP FOREIGN KEY FK_A3169008F98F144A');
        $this->addSql('DROP TABLE competence_logo');
        $this->addSql('DROP TABLE logo');
    }
}
