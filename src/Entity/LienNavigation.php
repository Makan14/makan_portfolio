<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LienNavigationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lien affiché dans la barre de navigation de l'en-tête.
 *
 * La cible accepte une ancre de la page d'accueil (« #projets ») ou une
 * adresse complète (« https://… »).
 */
#[ORM\Entity(repositoryClass: LienNavigationRepository::class)]
#[ORM\Table(name: 'lien_navigation')]
class LienNavigation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'validation.le_libelle_du_lien_est_obligatoire')]
    #[Assert\Length(max: 60)]
    private string $libelle = '';

    #[ORM\Column(length: 80, unique: true)]
    private string $slug = '';

    /** Ancre (« #projets ») ou adresse complète. */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'validation.la_destination_du_lien_est_obligatoire')]
    #[Assert\Length(max: 255)]
    #[Assert\Regex(
        pattern: '/^(#[-a-zA-Z0-9_]+|https?:\\/\\/[^\\s]+|\\/[^\\s]*)$/',
        message: 'validation.indiquez_une_ancre_projets_ou_une_adresse_commencant'
    )]
    private string $cible = '#';

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column]
    private bool $actif = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = $libelle;
        if ($this->slug === '') {
            $this->slug = self::genererSlug($libelle);
        }

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public static function genererSlug(string $texte): string
    {
        return Projet::genererSlug($texte);
    }

    public function getCible(): string
    {
        return $this->cible;
    }

    public function setCible(string $cible): static
    {
        $this->cible = $cible;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    /** Une cible commençant par « # » est une ancre de la page d'accueil. */
    public function isAncre(): bool
    {
        return str_starts_with($this->cible, '#');
    }
}
