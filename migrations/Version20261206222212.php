<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Contenu éditable depuis l'espace privé.
 *
 * Trois tables : les textes de la page d'accueil, les icônes de réseaux
 * sociaux de l'en-tête et les liens de la barre de navigation.
 */
final class Version20261206222212 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création des tables parametre_site, reseau_social et lien_navigation.';
    }

    public function up(Schema $schema): void
    {
        // Textes modifiables de la page d'accueil (une seule ligne).
        $this->addSql('CREATE TABLE lien_navigation (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(60) NOT NULL, slug VARCHAR(80) NOT NULL, cible VARCHAR(255) NOT NULL, position INT NOT NULL, actif TINYINT NOT NULL, UNIQUE INDEX UNIQ_61DACD79989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE parametre_site (id INT AUTO_INCREMENT NOT NULL, nom_affiche VARCHAR(120) NOT NULL, titre_principal VARCHAR(120) NOT NULL, titre_accent VARCHAR(120) NOT NULL, sous_titre LONGTEXT NOT NULL, libelle_bouton VARCHAR(60) NOT NULL, titre_projets VARCHAR(80) NOT NULL, titre_competences VARCHAR(80) NOT NULL, intro_competences LONGTEXT NOT NULL, titre_contact VARCHAR(80) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reseau_social (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(60) NOT NULL, slug VARCHAR(80) NOT NULL, url VARCHAR(255) NOT NULL, fichier VARCHAR(255) DEFAULT NULL, position INT NOT NULL, actif TINYINT NOT NULL, UNIQUE INDEX UNIQ_8FB5BCFA989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // Retour arrière : suppression des trois tables.
        $this->addSql('DROP TABLE lien_navigation');
        $this->addSql('DROP TABLE parametre_site');
        $this->addSql('DROP TABLE reseau_social');
    }
}
