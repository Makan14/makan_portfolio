<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\IsotopeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Isotope : mot-clé qui classe les projets et alimente leurs filtres publics.
 *
 * Les isotopes se gèrent depuis la liste des projets dans l'espace privé.
 */
#[ORM\Entity(repositoryClass: IsotopeRepository::class)]
#[ORM\Table(name: 'isotope')]
#[ORM\UniqueConstraint(name: 'uniq_isotope_slug', columns: ['slug'])]
#[ORM\UniqueConstraint(name: 'uniq_isotope_nom', columns: ['nom'])]
class Isotope
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'validation.le_nom_de_l_isotope_est_obligatoire')]
    #[Assert\Length(min: 2, max: 60, minMessage: 'validation.le_nom_doit_contenir_au_moins_limit_caracteres')]
    private string $nom = '';

    #[ORM\Column(length: 80, unique: true)]
    private string $slug = '';

    /** Les plus petits nombres apparaissent en premier dans les filtres. */
    #[ORM\Column]
    private int $position = 0;

    /** @var Collection<int, Projet> */
    #[ORM\ManyToMany(targetEntity: Projet::class, mappedBy: 'isotopes')]
    private Collection $projets;

    /** @var Collection<int, Certification> */
    #[ORM\ManyToMany(targetEntity: Certification::class, mappedBy: 'isotopes')]
    private Collection $certifications;

    public function __construct()
    {
        $this->projets = new ArrayCollection();
        $this->certifications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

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

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    /** @return Collection<int, Projet> */
    public function getProjets(): Collection
    {
        return $this->projets;
    }

    /** @return Collection<int, Certification> */
    public function getCertifications(): Collection
    {
        return $this->certifications;
    }

    public function ajouterCertification(Certification $certification): static
    {
        if (!$this->certifications->contains($certification)) {
            $this->certifications->add($certification);
        }
        return $this;
    }

    public function retirerCertification(Certification $certification): static
    {
        $this->certifications->removeElement($certification);
        return $this;
    }

    /**
     * Nombre de projets rattachés, tous statuts confondus.
     */
    public function getNombreProjets(): int
    {
        return $this->projets->count();
    }

    /**
     * Adresse lisible déduite du nom : « Full Stack » devient « full-stack ».
     */
    public static function genererSlug(string $nom): string
    {
        $slug = strtolower(trim($nom));
        $slug = strtr($slug, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a',
            'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
        ]);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug === '' ? 'isotope' : substr($slug, 0, 80);
    }
}
