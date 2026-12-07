<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Couleurs du titre de la page d'accueil.
 *
 * Deux colonnes sont ajoutées : la teinte du titre principal et celle de la
 * partie accentuée. La valeur « defaut » conserve le rendu d'origine.
 */
final class Version20261206234506 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout des couleurs du titre principal et de la partie accentuée.';
    }

    public function up(Schema $schema): void
    {
        // Colonnes ajoutées avec une valeur par défaut, puis remises dans
        // l'état attendu par l'entité : les lignes existantes reçoivent
        // « defaut » et gardent le rendu d'origine.
        $this->addSql("ALTER TABLE parametre_site ADD couleur_titre VARCHAR(20) NOT NULL DEFAULT 'defaut', ADD couleur_accent VARCHAR(20) NOT NULL DEFAULT 'defaut'");
        $this->addSql('ALTER TABLE parametre_site CHANGE couleur_titre couleur_titre VARCHAR(20) NOT NULL, CHANGE couleur_accent couleur_accent VARCHAR(20) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // Retour arrière : suppression des deux colonnes.
        $this->addSql('ALTER TABLE parametre_site DROP couleur_titre, DROP couleur_accent');
    }
}
