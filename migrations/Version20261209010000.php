<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Ajoute les diplômes et certificats filtrables par isotope. */
final class Version20261209010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création des diplômes et certificats avec images et isotopes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE certification (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, description LONGTEXT NOT NULL, annee INT NOT NULL, lien VARCHAR(255) DEFAULT NULL, image VARCHAR(255) NOT NULL, position INT NOT NULL, publie TINYINT(1) NOT NULL, date_creation DATETIME NOT NULL, UNIQUE INDEX uniq_certification_slug (slug), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE certification_isotope (certification_id INT NOT NULL, isotope_id INT NOT NULL, INDEX IDX_F544107ACB47068A (certification_id), INDEX IDX_F544107A8332B8A0 (isotope_id), PRIMARY KEY(certification_id, isotope_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE certification_isotope ADD CONSTRAINT FK_F544107ACB47068A FOREIGN KEY (certification_id) REFERENCES certification (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE certification_isotope ADD CONSTRAINT FK_F544107A8332B8A0 FOREIGN KEY (isotope_id) REFERENCES isotope (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE certification_isotope');
        $this->addSql('DROP TABLE certification');
    }
}
