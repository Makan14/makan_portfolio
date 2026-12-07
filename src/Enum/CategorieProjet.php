<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Catégories de projets affichées dans les filtres du portfolio.
 */
enum CategorieProjet: string
{
    case FRONT_END = 'front_end';
    case BACK_END = 'back_end';
    case FULL_STACK = 'full_stack';
    case APPLI_MOBILE = 'appli_mobile';

    /**
     * Libellé affiché dans l'interface, en français.
     */
    /**
     * Libellé affiché, dans la langue de la session.
     *
     * La traduction est résolue par le traducteur de Symfony : la valeur
     * retournée reste utilisable telle quelle dans un template.
     */
    public function label(): string
    {
        return match ($this) {
            self::FRONT_END => 'projets.categorie.front_end',
            self::BACK_END => 'projets.categorie.back_end',
            self::FULL_STACK => 'projets.categorie.full_stack',
            self::APPLI_MOBILE => 'projets.categorie.appli_mobile',
        };
    }

    /**
     * Clé de traduction utilisée dans les templates.
     */
    public function cleTraduction(): string
    {
        return 'projets.categorie.' . $this->value;
    }

    /**
     * Liste des valeurs acceptées par les filtres.
     *
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_map(static fn (self $categorie): string => $categorie->value, self::cases());
    }
}
