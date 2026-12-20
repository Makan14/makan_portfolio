<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CompetenceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Bloc de compétences affiché sur la page d'accueil.
 *
 * Exemple : « Full-Stack » avec ses logos, ou « IA » avec ses outils.
 */
#[ORM\Entity(repositoryClass: CompetenceRepository::class)]
#[ORM\Table(name: 'competence')]
#[ORM\UniqueConstraint(name: 'uniq_competence_slug', columns: ['slug'])]
class Competence
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'validation.le_titre_du_bloc_est_obligatoire')]
    #[Assert\Length(min: 2, max: 120)]
    private string $titre = '';

    #[ORM\Column(length: 160, unique: true)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'validation.la_description_est_obligatoire')]
    #[Assert\Length(min: 10, max: 1500)]
    private string $description = '';

    /**
     * Logos affichés sous le bloc.
     *
     * Chaque logo est un enregistrement à part, envoyé depuis l'espace privé :
     * aucune icône n'est codée en dur dans les templates.
     *
     * @var Collection<int, Logo>
     */
    #[ORM\ManyToMany(targetEntity: Logo::class, inversedBy: 'competences')]
    #[ORM\JoinTable(name: 'competence_logo')]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    #[Assert\Count(max: 12, maxMessage: 'validation.un_bloc_affiche_au_maximum_limit_logos')]
    private Collection $logos;

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateCreation;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->logos = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;
        if ($this->slug === '') {
            $this->slug = self::genererSlug($titre);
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

    /**
     * Construit un slug à partir du titre du bloc.
     */
    public static function genererSlug(string $texte): string
    {
        return Projet::genererSlug($texte);
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /** @return Collection<int, Logo> */
    public function getLogos(): Collection
    {
        return $this->logos;
    }

    /**
     * Remplace la liste des logos.
     *
     * Nécessaire au formulaire du back-office : sans ce point d'entrée,
     * l'enregistrement d'un bloc échoue (« could not determine access type »).
     *
     * @param iterable<Logo> $logos
     */
    public function setLogos(iterable $logos): static
    {
        $this->logos = new ArrayCollection();

        foreach ($logos as $logo) {
            $this->ajouterLogo($logo);
        }

        return $this;
    }

    public function ajouterLogo(Logo $logo): static
    {
        if (!$this->logos->contains($logo)) {
            $this->logos->add($logo);
            $logo->ajouterCompetence($this);
        }

        return $this;
    }

    public function retirerLogo(Logo $logo): static
    {
        $this->logos->removeElement($logo);
        $logo->retirerCompetence($this);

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

    public function getDateCreation(): \DateTimeImmutable
    {
        return $this->dateCreation;
    }
}
