<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Retire les isotopes des compétences : ils ne classent plus que les projets. */
final class Version20261207040000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Retrait de la relation entre isotopes et blocs de compétences';
    }

    public function up(Schema $schema): void
    {
        $tables = $this->connection->createSchemaManager()->listTableNames();
        if (in_array('competence_isotope', $tables, true)) {
            $this->addSql('DROP TABLE competence_isotope');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TABLE competence_isotope (competence_id INT NOT NULL, isotope_id INT NOT NULL, INDEX IDX_B4EFA16615761DAB (competence_id), INDEX IDX_B4EFA1668332B8A0 (isotope_id), PRIMARY KEY (competence_id, isotope_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE competence_isotope ADD CONSTRAINT FK_B4EFA16615761DAB FOREIGN KEY (competence_id) REFERENCES competence (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE competence_isotope ADD CONSTRAINT FK_B4EFA1668332B8A0 FOREIGN KEY (isotope_id) REFERENCES isotope (id) ON DELETE CASCADE');
    }
}
