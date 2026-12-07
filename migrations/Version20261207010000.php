<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Rattache les logos existants aux blocs de compétences.
 *
 * Sur une base installée sans les données de démonstration, les logos sont
 * présents mais aucun bloc ne les affiche : les cadres montrent alors
 * « Les logos de ce bloc arrivent bientôt ». Cette reprise rétablit les
 * rattachements d'origine. Elle est sans effet sur les blocs qui ont déjà
 * au moins un logo, et ne supprime jamais rien.
 */
final class Version20261207010000 extends AbstractMigration
{
    /**
     * Bloc attendu => logos attendus (identifiants de la table logo).
     *
     * @var array<string, list<string>>
     */
    private const RATTACHEMENTS = [
        'full-stack' => ['cloud-shell', 'colonne'],
        'front-end' => ['raycast'],
        'ia-et-outils' => ['gemini', 'cloud-shell', 'raycast'],
    ];

    public function getDescription(): string
    {
        return 'Rattache les logos Gemini, Cloud Shell, Raycast et Colonne aux blocs de compétences.';
    }

    public function up(Schema $schema): void
    {
        foreach (self::RATTACHEMENTS as $slugCompetence => $slugsLogos) {
            // Le bloc n'existe pas sur cette base : rien à faire pour lui.
            $idCompetence = $this->connection->fetchOne(
                'SELECT id FROM competence WHERE slug = ?',
                [$slugCompetence]
            );

            if ($idCompetence === false || $idCompetence === null) {
                continue;
            }

            // Le bloc a déjà des logos : le propriétaire a fait son choix, on n'y touche pas.
            $dejaRattaches = (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM competence_logo WHERE competence_id = ?',
                [$idCompetence]
            );

            if ($dejaRattaches > 0) {
                continue;
            }

            foreach ($slugsLogos as $slugLogo) {
                $idLogo = $this->connection->fetchOne(
                    'SELECT id FROM logo WHERE slug = ?',
                    [$slugLogo]
                );

                if ($idLogo === false || $idLogo === null) {
                    continue;
                }

                // INSERT ... SELECT : la ligne n'est créée que si elle n'existe pas.
                $this->addSql(
                    'INSERT INTO competence_logo (competence_id, logo_id) '
                    . 'SELECT ?, ? FROM DUAL '
                    . 'WHERE NOT EXISTS (SELECT 1 FROM ('
                    . 'SELECT competence_id FROM competence_logo WHERE competence_id = ? AND logo_id = ? LIMIT 1'
                    . ') AS existant)',
                    [$idCompetence, $idLogo, $idCompetence, $idLogo]
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        // Aucune suppression : les rattachements peuvent être défaits depuis l'espace privé.
    }
}
