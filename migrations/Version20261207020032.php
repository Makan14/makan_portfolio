<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Catégories de fichiers de l'écran Logos.
 *
 * Chaque fichier reçoit une catégorie (réseaux sociaux, projets, compétences)
 * et les fichiers déjà envoyés sont déplacés dans le sous-dossier de la leur.
 * La catégorie « réseaux sociaux » reprend les icônes saisies dans l'écran
 * Réseaux sociaux, qui devient un simple formulaire de lien.
 */
final class Version20261207020032 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de la catégorie des fichiers images et déplacement de ceux déjà envoyés.';
    }

    public function up(Schema $schema): void
    {
        // La colonne est ajoutée tout de suite : les requêtes suivantes en
        // dépendent, alors que addSql() ne s'exécute qu'à la fin de la méthode.
        $this->connection->executeStatement(
            "ALTER TABLE logo ADD categorie VARCHAR(30) DEFAULT 'competences' NOT NULL"
        );

        // Les icônes de réseaux sociaux déjà envoyées basculent dans la
        // catégorie correspondante.
        $icones = $this->connection->fetchFirstColumn(
            'SELECT fichier FROM reseau_social WHERE fichier IS NOT NULL'
        );

        foreach ($icones as $fichier) {
            $this->connection->executeStatement(
                'UPDATE logo SET categorie = ? WHERE fichier = ?',
                ['reseaux_sociaux', $fichier]
            );
        }

        // Déplacement physique des fichiers vers le dossier de leur catégorie.
        $racine = dirname(__DIR__) . '/public/uploads/';
        $dossiers = [
            'reseaux_sociaux' => 'icones-reseaux',
            'competences' => 'icones-competences',
        ];

        foreach ($dossiers as $categorie => $dossier) {
            $fichiers = $this->connection->fetchFirstColumn(
                'SELECT fichier FROM logo WHERE categorie = ? AND fichier IS NOT NULL',
                [$categorie]
            );

            foreach ($fichiers as $fichier) {
                $source = $racine . 'logos/' . $fichier;
                $cible = $racine . $dossier . '/' . $fichier;

                if (is_file($source) && !is_file($cible)) {
                    if (!is_dir(dirname($cible))) {
                        mkdir(dirname($cible), 0775, true);
                    }
                    rename($source, $cible);
                }
            }
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE logo DROP categorie');
    }
}
