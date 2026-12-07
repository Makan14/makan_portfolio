<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Catégories de projets gérables depuis l'espace privé.
 *
 * L'ancienne colonne « projet.categorie » contenait une valeur figée dans le
 * code (front_end, back_end, full_stack, appli_mobile). Elle est reprise dans
 * une table dédiée : les quatre catégories existantes deviennent modifiables,
 * supprimables, et de nouvelles peuvent être ajoutées sans toucher au code.
 *
 * Les données sont recopiées avant la suppression de la colonne : aucun projet
 * ne perd son étiquette.
 */
final class Version20261207030051 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Catégories de projets en base, reprises de la colonne projet.categorie';
    }

    public function up(Schema $schema): void
    {
        // 1. Tables de la relation plusieurs-à-plusieurs.
        $this->addSql('CREATE TABLE categorie_projet (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(60) NOT NULL, slug VARCHAR(80) NOT NULL, position INT NOT NULL, UNIQUE INDEX uniq_categorie_projet_slug (slug), UNIQUE INDEX uniq_categorie_projet_nom (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');

        // 2. Les quatre catégories d'origine, dans l'ordre d'affichage connu.
        $this->addSql("INSERT INTO categorie_projet (nom, slug, position) VALUES
            ('Front end', 'front-end', 1),
            ('Back end', 'back-end', 2),
            ('Full Stack', 'full-stack', 3),
            ('Application mobile', 'application-mobile', 4)");

        $this->addSql('CREATE TABLE projet_categorie (projet_id INT NOT NULL, categorie_projet_id INT NOT NULL, INDEX IDX_6A8331E0C18272 (projet_id), INDEX IDX_6A8331E0AD9E8D75 (categorie_projet_id), PRIMARY KEY (projet_id, categorie_projet_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE projet_categorie ADD CONSTRAINT FK_6A8331E0C18272 FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE projet_categorie ADD CONSTRAINT FK_6A8331E0AD9E8D75 FOREIGN KEY (categorie_projet_id) REFERENCES categorie_projet (id) ON DELETE CASCADE');

        // 3. Reprise des catégories existantes : chaque projet garde la sienne.
        $this->addSql("INSERT INTO projet_categorie (projet_id, categorie_projet_id)
            SELECT p.id, c.id
            FROM projet p
            INNER JOIN categorie_projet c ON c.slug = REPLACE(p.categorie, '_', '-')");

        // 4. L'ancienne colonne n'a plus d'utilité.
        $this->addSql('ALTER TABLE projet DROP categorie');
    }

    public function down(Schema $schema): void
    {
        // Colonne d'origine, avec la catégorie par défaut utilisée jusqu'ici.
        $this->addSql("ALTER TABLE projet ADD categorie VARCHAR(40) NOT NULL DEFAULT 'full_stack'");

        // On restitue la première catégorie de chaque projet, à défaut Full Stack.
        $this->addSql("UPDATE projet p
            INNER JOIN (
                SELECT pc.projet_id, MIN(c.slug) AS slug
                FROM projet_categorie pc
                INNER JOIN categorie_projet c ON c.id = pc.categorie_projet_id
                GROUP BY pc.projet_id
            ) AS choix ON choix.projet_id = p.id
            SET p.categorie = REPLACE(choix.slug, '-', '_')");

        $this->addSql('ALTER TABLE projet_categorie DROP FOREIGN KEY FK_6A8331E0C18272');
        $this->addSql('ALTER TABLE projet_categorie DROP FOREIGN KEY FK_6A8331E0AD9E8D75');
        $this->addSql('DROP TABLE projet_categorie');
        $this->addSql('DROP TABLE categorie_projet');
    }
}
