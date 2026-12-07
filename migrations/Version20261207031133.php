<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * De « catégorie de projet » à « isotope ».
 *
 * Les tables sont renommées sans perte : les catégories déjà créées deviennent
 * des isotopes et les projets restent rattachés. Une nouvelle table relie les
 * isotopes aux blocs de compétences : ce sont eux qui alimentent désormais les
 * filtres de la section « Compétences » du site.
 *
 * Les index sont recréés plutôt que renommés pour rester compatibles avec les
 * versions de MariaDB livrées avec XAMPP qui ne prennent pas en charge RENAME INDEX.
 */
final class Version20261207031133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Renommage des catégories de projets en isotopes et liaison aux compétences';
    }

    public function up(Schema $schema): void
    {
        $gestionnaire = $this->connection->createSchemaManager();
        $tables = $gestionnaire->listTableNames();

        // 1. Table des isotopes. Une première tentative peut avoir renommé la
        // table avant d'échouer sur un ancien serveur MariaDB : les deux états
        // sont donc acceptés.
        $tableIsotopes = in_array('isotope', $tables, true) ? 'isotope' : 'categorie_projet';
        if (in_array('categorie_projet', $tables, true) && !in_array('isotope', $tables, true)) {
            $this->addSql('RENAME TABLE categorie_projet TO isotope');
        }

        $indexIsotopes = array_map(
            static fn ($definition): string => $definition->getName(),
            $gestionnaire->listTableIndexes($tableIsotopes)
        );
        $renommagesIndexIsotopes = [
            'uniq_categorie_projet_slug' => ['uniq_isotope_slug', 'slug'],
            'uniq_categorie_projet_nom' => ['uniq_isotope_nom', 'nom'],
        ];
        foreach ($renommagesIndexIsotopes as $ancien => [$nouveau, $colonne]) {
            if (in_array($ancien, $indexIsotopes, true)) {
                $this->addSql(sprintf('ALTER TABLE isotope DROP INDEX %s', $ancien));
            }
            if (!in_array($nouveau, $indexIsotopes, true)) {
                $this->addSql(sprintf('ALTER TABLE isotope ADD UNIQUE INDEX %s (%s)', $nouveau, $colonne));
            }
        }

        // 2. Table de liaison des projets. Les clés étrangères sont retirées
        // avant les index, puis recréées avec les noms attendus par Doctrine.
        if (in_array('projet_categorie', $tables, true) && !in_array('projet_isotope', $tables, true)) {
            $this->addSql('ALTER TABLE projet_categorie DROP FOREIGN KEY FK_6A8331E0AD9E8D75');
            $this->addSql('ALTER TABLE projet_categorie DROP FOREIGN KEY FK_6A8331E0C18272');
            $this->addSql('ALTER TABLE projet_categorie DROP INDEX IDX_6A8331E0AD9E8D75');
            $this->addSql('ALTER TABLE projet_categorie DROP INDEX IDX_6A8331E0C18272');
            $this->addSql('RENAME TABLE projet_categorie TO projet_isotope');
            // CHANGE COLUMN est compris par les versions de MariaDB antérieures
            // à la prise en charge de RENAME COLUMN.
            $this->addSql('ALTER TABLE projet_isotope CHANGE COLUMN categorie_projet_id isotope_id INT NOT NULL');
            $this->addSql('ALTER TABLE projet_isotope ADD INDEX IDX_228D433D8332B8A0 (isotope_id)');
            $this->addSql('ALTER TABLE projet_isotope ADD INDEX IDX_228D433DC18272 (projet_id)');
            $this->addSql('ALTER TABLE projet_isotope ADD CONSTRAINT FK_228D433DC18272 FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE projet_isotope ADD CONSTRAINT FK_228D433D8332B8A0 FOREIGN KEY (isotope_id) REFERENCES isotope (id) ON DELETE CASCADE');
        }

        // 3. Isotopes des blocs de compétences.
        if (!in_array('competence_isotope', $tables, true)) {
            $this->addSql('CREATE TABLE competence_isotope (competence_id INT NOT NULL, isotope_id INT NOT NULL, INDEX IDX_B4EFA16615761DAB (competence_id), INDEX IDX_B4EFA1668332B8A0 (isotope_id), PRIMARY KEY (competence_id, isotope_id)) DEFAULT CHARACTER SET utf8mb4');
            $this->addSql('ALTER TABLE competence_isotope ADD CONSTRAINT FK_B4EFA16615761DAB FOREIGN KEY (competence_id) REFERENCES competence (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE competence_isotope ADD CONSTRAINT FK_B4EFA1668332B8A0 FOREIGN KEY (isotope_id) REFERENCES isotope (id) ON DELETE CASCADE');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE competence_isotope');

        $this->addSql('ALTER TABLE projet_isotope DROP FOREIGN KEY FK_228D433D8332B8A0');
        $this->addSql('ALTER TABLE projet_isotope DROP FOREIGN KEY FK_228D433DC18272');
        $this->addSql('ALTER TABLE projet_isotope DROP INDEX IDX_228D433D8332B8A0');
        $this->addSql('ALTER TABLE projet_isotope DROP INDEX IDX_228D433DC18272');
        $this->addSql('RENAME TABLE projet_isotope TO projet_categorie');
        $this->addSql('ALTER TABLE projet_categorie CHANGE COLUMN isotope_id categorie_projet_id INT NOT NULL');
        $this->addSql('ALTER TABLE projet_categorie ADD INDEX IDX_6A8331E0C18272 (projet_id)');
        $this->addSql('ALTER TABLE projet_categorie ADD INDEX IDX_6A8331E0AD9E8D75 (categorie_projet_id)');
        $this->addSql('ALTER TABLE projet_categorie ADD CONSTRAINT FK_6A8331E0C18272 FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE projet_categorie ADD CONSTRAINT FK_6A8331E0AD9E8D75 FOREIGN KEY (categorie_projet_id) REFERENCES isotope (id) ON DELETE CASCADE');
        $this->addSql('RENAME TABLE isotope TO categorie_projet');
        $this->addSql('ALTER TABLE categorie_projet DROP INDEX uniq_isotope_slug');
        $this->addSql('ALTER TABLE categorie_projet DROP INDEX uniq_isotope_nom');
        $this->addSql('ALTER TABLE categorie_projet ADD UNIQUE INDEX uniq_categorie_projet_slug (slug)');
        $this->addSql('ALTER TABLE categorie_projet ADD UNIQUE INDEX uniq_categorie_projet_nom (nom)');
    }
}
