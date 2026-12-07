<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajoute le slug aux logos.
 *
 * Le back-office utilise ce slug dans ses URL : aucun identifiant numérique
 * n'apparaît côté navigateur, conformément à la règle du projet.
 */
final class Version20261206210453 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout du slug unique à la table logo.';
    }

    public function up(Schema $schema): void
    {
        // Colonne d'abord nullable pour les logos déjà enregistrés.
        $this->addSql('ALTER TABLE logo ADD slug VARCHAR(80) DEFAULT NULL');
        // Des slugs provisoires sont générés à partir du nom.
        $this->addSql('UPDATE logo SET slug = CONCAT("logo-", id) WHERE slug IS NULL');
        $this->addSql('ALTER TABLE logo MODIFY slug VARCHAR(80) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E48E9A13989D9B62 ON logo (slug)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_E48E9A13989D9B62 ON logo');
        $this->addSql('ALTER TABLE logo DROP slug');
    }
}
