<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Ajoute le type d'entrée (diplôme ou certification) aux éléments existants. */
final class Version20261210010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout du type diplôme ou certification aux entrées existantes';
    }

    public function up(Schema $schema): void
    {
        // Les entrées déjà enregistrées restent des diplômes par défaut.
        $this->addSql('ALTER TABLE certification ADD est_certification TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE certification DROP est_certification');
    }
}
