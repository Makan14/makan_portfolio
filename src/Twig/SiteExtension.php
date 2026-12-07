<?php

declare(strict_types=1);

namespace App\Twig;

use App\Repository\LienNavigationRepository;
use App\Repository\ReseauSocialRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Fournit l'en-tête du site à toutes les pages.
 *
 * Les icônes de réseaux et les liens de navigation sont lus une seule fois
 * par requête, puis réutilisés : le gabarit de base reste identique sur
 * l'accueil, les fiches projet et l'espace privé.
 */
class SiteExtension extends AbstractExtension
{
    /** @var list<\App\Entity\ReseauSocial>|null */
    private ?array $reseaux = null;

    /** @var list<\App\Entity\LienNavigation>|null */
    private ?array $liens = null;

    public function __construct(
        private readonly ReseauSocialRepository $reseauSocialRepository,
        private readonly LienNavigationRepository $lienNavigationRepository,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('reseaux_site', $this->reseauxSite(...)),
            new TwigFunction('navigation_site', $this->navigationSite(...)),
        ];
    }

    /** @return list<\App\Entity\ReseauSocial> */
    public function reseauxSite(): array
    {
        return $this->reseaux ??= $this->reseauSocialRepository->trouverActifs();
    }

    /** @return list<\App\Entity\LienNavigation> */
    public function navigationSite(): array
    {
        return $this->liens ??= $this->lienNavigationRepository->trouverActifs();
    }
}
