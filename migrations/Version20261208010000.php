<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Relie la bibliothèque Logos aux réseaux, projets et blocs de compétences. */
final class Version20261208010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Connexion des fichiers Logos aux sections Réseaux, Projets et Compétences';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE logo ADD url VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE reseau_social ADD logo_id INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8FB5BCFAF98F144A ON reseau_social (logo_id)');
        $this->addSql('ALTER TABLE reseau_social ADD CONSTRAINT FK_RESEAU_SOCIAL_LOGO FOREIGN KEY (logo_id) REFERENCES logo (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE projet ADD logo_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_50159CA9F98F144A ON projet (logo_id)');
        $this->addSql('ALTER TABLE projet ADD CONSTRAINT FK_PROJET_LOGO FOREIGN KEY (logo_id) REFERENCES logo (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projet DROP FOREIGN KEY FK_PROJET_LOGO');
        $this->addSql('DROP INDEX IDX_50159CA9F98F144A ON projet');
        $this->addSql('ALTER TABLE projet DROP logo_id');
        $this->addSql('ALTER TABLE reseau_social DROP FOREIGN KEY FK_RESEAU_SOCIAL_LOGO');
        $this->addSql('DROP INDEX UNIQ_8FB5BCFAF98F144A ON reseau_social');
        $this->addSql('ALTER TABLE reseau_social DROP logo_id');
        $this->addSql('ALTER TABLE logo DROP url');
    }
}
