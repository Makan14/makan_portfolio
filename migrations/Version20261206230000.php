<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Contenu de départ de l'en-tête et de l'accueil.
 *
 * Ces trois tables viennent d'être créées : sans cette reprise, la barre de
 * navigation et les icônes de réseaux resteraient vides sur une base
 * existante. Les valeurs déjà saisies ne sont jamais écrasées : chaque
 * insertion est ignorée si la ligne existe ou si une icône est déjà
 * enregistrée. Aucune autre table n'est touchée.
 */
final class Version20261206230000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Contenu de départ : textes de l\'accueil, icônes GitHub et LinkedIn, liens de navigation.';
    }

    public function up(Schema $schema): void
    {
        // 1. Textes de la page d'accueil : uniquement si la table est vide.
        $this->addSql(<<<'SQL'
            INSERT INTO parametre_site
                (nom_affiche, titre_principal, titre_accent, sous_titre, libelle_bouton,
                 titre_projets, titre_competences, intro_competences, titre_contact)
            SELECT 'Makan MACALOU',
                   'Développeur',
                   'Full Stack',
                   'Je conçois et développe des applications web complètes, de l''interface aux bases de données, avec Symfony, PHP et JavaScript.',
                   'Explore mon portfolio',
                   'Projets',
                   'Compétences',
                   'Les technologies que j''utilise au quotidien, du prototype à la mise en production.',
                   'Contact'
            FROM DUAL
            WHERE NOT EXISTS (SELECT 1 FROM (SELECT id FROM parametre_site LIMIT 1) AS existant)
            SQL);

        // 2. Icônes GitHub et LinkedIn : insérées ensemble, uniquement si le
        //    propriétaire n'a encore créé aucune icône. Les deux lignes partent
        //    dans la même requête, sinon la seconde verrait la table déjà remplie.
        $this->addSql(<<<'SQL'
            INSERT INTO reseau_social (nom, slug, url, fichier, position, actif)
            SELECT defauts.nom, defauts.slug, defauts.url, defauts.fichier, defauts.position, 1
            FROM (
                SELECT 'GitHub' AS nom, 'github' AS slug,
                       'https://github.com/Makan14' AS url, 'github.svg' AS fichier, 1 AS position
                UNION ALL
                SELECT 'LinkedIn', 'linkedin',
                       'https://www.linkedin.com/in/makan-macalou-developpeur-web/', 'linkedin.svg', 2
            ) AS defauts
            WHERE NOT EXISTS (SELECT 1 FROM (SELECT id FROM reseau_social LIMIT 1) AS existant)
            SQL);

        // 3. Liens de la barre de navigation : ajoutés à l'unité, sans doublon.
        $liens = [
            ['Accueil', 'accueil', '#accueil', 1],
            ['Projets', 'projets', '#projets', 2],
            ['Compétences', 'competences', '#competences', 3],
            ['Contact', 'contact', '#contact', 4],
        ];

        foreach ($liens as [$libelle, $slug, $cible, $position]) {
            $this->addSql(
                'INSERT INTO lien_navigation (libelle, slug, cible, position, actif) '
                . 'SELECT ?, ?, ?, ?, 1 FROM DUAL '
                . 'WHERE NOT EXISTS (SELECT 1 FROM (SELECT id FROM lien_navigation WHERE slug = ? LIMIT 1) AS existant)',
                [$libelle, $slug, $cible, $position, $slug]
            );
        }
    }

    public function down(Schema $schema): void
    {
        // Les tables sont supprimées par la migration de création : rien à défaire ici.
    }
}
