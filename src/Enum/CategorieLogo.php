<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Catégories de fichiers gérées depuis l'écran « Logos ».
 *
 * Chaque catégorie correspond à une partie du site et accepte ses propres
 * formats de fichier : une icône de réseau social n'a pas les mêmes besoins
 * qu'une image de projet.
 */
enum CategorieLogo: string
{
    case RESEAUX_SOCIAUX = 'reseaux_sociaux';
    case PROJETS = 'projets';
    case COMPETENCES = 'competences';

    /** Libellé affiché, sous forme de clé de traduction. */
    public function libelle(): string
    {
        return match ($this) {
            self::RESEAUX_SOCIAUX => 'logo_categorie.reseaux_sociaux',
            self::PROJETS => 'logo_categorie.projets',
            self::COMPETENCES => 'logo_categorie.competences',
        };
    }

    /** Explication affichée sous les filtres de la catégorie. */
    public function description(): string
    {
        return match ($this) {
            self::RESEAUX_SOCIAUX => 'logo_categorie.reseaux_sociaux_texte',
            self::PROJETS => 'logo_categorie.projets_texte',
            self::COMPETENCES => 'logo_categorie.competences_texte',
        };
    }

    /** Nom du sous-dossier de public/uploads qui reçoit les fichiers. */
    public function dossier(): string
    {
        return match ($this) {
            self::RESEAUX_SOCIAUX => 'icones-reseaux',
            self::PROJETS => 'icones-projets',
            self::COMPETENCES => 'icones-competences',
        };
    }

    /**
     * Types MIME acceptés pour cette catégorie.
     *
     * Les réseaux sociaux et les compétences demandent une image nette et
     * légère ; les projets acceptent en plus le PDF, utile pour une
     * miniature fournie par un client.
     *
     * @return list<string>
     */
    public function typesAcceptes(): array
    {
        $images = ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'];

        return match ($this) {
            self::RESEAUX_SOCIAUX => $images,
            self::COMPETENCES => $images,
            self::PROJETS => [...$images, 'application/pdf'],
        };
    }

    /** Valeur de l'attribut « accept » du champ fichier. */
    public function accept(): string
    {
        $extensions = match ($this) {
            self::RESEAUX_SOCIAUX, self::COMPETENCES => ['.png', '.jpg', '.jpeg', '.webp', '.svg'],
            self::PROJETS => ['.png', '.jpg', '.jpeg', '.webp', '.svg', '.pdf'],
        };

        return implode(',', [...$extensions, ...$this->typesAcceptes()]);
    }

    /** Taille maximale d'un fichier, telle qu'attendue par le validateur. */
    public function tailleMaximale(): string
    {
        return match ($this) {
            self::RESEAUX_SOCIAUX => '2M',
            self::PROJETS => '8M',
            self::COMPETENCES => '8M',
        };
    }

    /** Message affiché sous le champ fichier. */
    public function aideFichier(): string
    {
        return match ($this) {
            self::RESEAUX_SOCIAUX => 'logo_categorie.aide_reseaux',
            self::PROJETS => 'logo_categorie.aide_projets',
            self::COMPETENCES => 'logo_categorie.aide_competences',
        };
    }

    /** Clé de traduction du message d'erreur sur le format. */
    public function messageFormat(): string
    {
        return match ($this) {
            self::RESEAUX_SOCIAUX => 'logo_categorie.format_reseaux',
            self::PROJETS => 'logo_categorie.format_projets',
            self::COMPETENCES => 'logo_categorie.format_competences',
        };
    }

    /** Clé de traduction du message d'erreur sur la taille. */
    public function messageTaille(): string
    {
        return match ($this) {
            self::RESEAUX_SOCIAUX => 'logo_categorie.taille_reseaux',
            self::PROJETS => 'logo_categorie.taille_projets',
            self::COMPETENCES => 'logo_categorie.taille_competences',
        };
    }
}
