<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Ajoute les catégories de départ utilisées par les filtres partagés. */
final class Version20261211010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout des catégories Front end, Back end et IA si elles sont absentes';
    }

    public function up(Schema $schema): void
    {
        $categories = [
            ['Front end', 'front-end'],
            ['Back end', 'back-end'],
            ['IA', 'ia'],
        ];
        $position = (int) $this->connection->fetchOne('SELECT COALESCE(MAX(position), 0) FROM isotope');

        foreach ($categories as [$nom, $slug]) {
            $existe = (int) $this->connection->fetchOne(
                'SELECT COUNT(id) FROM isotope WHERE slug = ?',
                [$slug]
            );
            if ($existe > 0) {
                continue;
            }

            ++$position;
            $this->addSql(
                'INSERT INTO isotope (nom, slug, position) VALUES (?, ?, ?)',
                [$nom, $slug, $position]
            );
        }
    }

    public function down(Schema $schema): void
    {
        // Les catégories peuvent avoir été renommées ou utilisées depuis l'ajout :
        // on ne les efface pas automatiquement pour préserver les entrées du portfolio.
    }
}
