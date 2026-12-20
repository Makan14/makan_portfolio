<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProjetRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Projet présenté dans la section « Mes projets ».
 *
 * Les projets sont identifiés par un slug dans les URL : aucun identifiant
 * numérique n'apparaît côté visiteur.
 */
#[ORM\Entity(repositoryClass: ProjetRepository::class)]
#[ORM\Table(name: 'projet')]
#[ORM\UniqueConstraint(name: 'uniq_projet_slug', columns: ['slug'])]
#[ORM\HasLifecycleCallbacks]
class Projet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'validation.le_nom_du_projet_est_obligatoire')]
    #[Assert\Length(min: 2, max: 160, minMessage: 'validation.le_nom_doit_contenir_au_moins_limit_caracteres')]
    private string $nom = '';

    #[ORM\Column(length: 180, unique: true)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'validation.la_description_est_obligatoire')]
    #[Assert\Length(min: 20, max: 2000, minMessage: 'validation.la_description_doit_contenir_au_moins_limit_caracteres')]
    private string $description = '';

    /**
     * Isotopes du projet, affichés sous forme de filtres.
     *
     * Plusieurs isotopes par projet : un projet peut être à la fois
     * « Front-end » et « Full Stack », et de nouveaux isotopes peuvent être
     * créés sans toucher au code.
     *
     * @var Collection<int, Isotope>
     */
    #[ORM\ManyToMany(targetEntity: Isotope::class, inversedBy: 'projets')]
    #[ORM\JoinTable(name: 'projet_isotope')]
    private Collection $isotopes;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(
        message: 'validation.le_lien_du_projet_doit_etre_une_adresse_complete_par',
        requireTld: true
    )]
    #[Assert\Length(max: 255)]
    private ?string $lien = null;

    /** Nom du fichier image historique stocké dans public/uploads/projets. */
    #[ORM\Column(name: 'image', length: 255, nullable: true)]
    private ?string $image = null;

    /** Image de projet réutilisée depuis la bibliothèque Logos. */
    #[ORM\ManyToOne(targetEntity: Logo::class, inversedBy: 'projets')]
    #[ORM\JoinColumn(name: 'logo_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Logo $logo = null;

    /**
     * Fichier envoyé depuis le formulaire : non mappé en base.
     */
    #[Assert\Image(
        maxSize: '4M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        mimeTypesMessage: 'validation.formats_acceptes_jpg_png_ou_webp',
        maxSizeMessage: 'validation.l_image_ne_doit_pas_depasser_limit_suffix'
    )]
    private ?File $fichierImage = null;

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column]
    private bool $publie = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateCreation;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateModification;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->dateModification = new \DateTimeImmutable();
        $this->isotopes = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function rafraichirDateModification(): void
    {
        $this->dateModification = new \DateTimeImmutable();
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
        $this->nom = $nom;
        $this->slug = self::genererSlug($nom);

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

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /** @return Collection<int, Isotope> */
    public function getIsotopes(): Collection
    {
        return $this->isotopes;
    }

    public function ajouterIsotope(Isotope $isotope): static
    {
        if (!$this->isotopes->contains($isotope)) {
            $this->isotopes->add($isotope);
        }

        return $this;
    }

    /**
     * Remplace tous les isotopes, utilisé par le formulaire d'édition.
     *
     * @param iterable<Isotope> $isotopes
     */
    public function setIsotopes(iterable $isotopes): static
    {
        $this->isotopes = new ArrayCollection();

        foreach ($isotopes as $isotope) {
            $this->isotopes->add($isotope);
        }

        return $this;
    }

    public function retirerIsotope(Isotope $isotope): static
    {
        $this->isotopes->removeElement($isotope);

        return $this;
    }

    /**
     * Noms des isotopes du projet, séparés par une virgule.
     */
    public function getNomsIsotopes(): string
    {
        return implode(', ', array_map(
            static fn (Isotope $isotope): string => $isotope->getNom(),
            $this->isotopes->toArray()
        ));
    }

    public function getLien(): ?string
    {
        return $this->lien;
    }

    public function setLien(?string $lien): static
    {
        $this->lien = $lien;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getLogo(): ?Logo
    {
        return $this->logo;
    }

    public function setLogo(?Logo $logo): static
    {
        if ($this->logo === $logo) {
            return $this;
        }
        $this->logo?->retirerProjet($this);
        $this->logo = $logo;
        $this->logo?->ajouterProjet($this);

        return $this;
    }

    public function getCheminImagePublic(): ?string
    {
        if ($this->logo !== null) {
            return $this->logo->getCheminPublic();
        }

        return $this->image !== null && $this->image !== '' ? 'uploads/projets/' . $this->image : null;
    }

    public function getFichierImage(): ?File
    {
        return $this->fichierImage;
    }

    public function setFichierImage(?File $fichierImage): static
    {
        $this->fichierImage = $fichierImage;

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

    public function isPublie(): bool
    {
        return $this->publie;
    }

    public function setPublie(bool $publie): static
    {
        $this->publie = $publie;

        return $this;
    }

    public function getDateCreation(): \DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function getDateModification(): \DateTimeImmutable
    {
        return $this->dateModification;
    }

    /**
     * Construit un slug lisible à partir du nom du projet.
     */
    public static function genererSlug(string $texte): string
    {
        $texte = trim($texte);
        $texte = strtr($texte, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a',
            'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
            'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'É' => 'E', 'È' => 'E',
            'Ê' => 'E', 'Ë' => 'E', 'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O',
            'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ÿ' => 'Y',
        ]);
        $texte = strtolower($texte);
        $texte = preg_replace('/[^a-z0-9]+/', '-', $texte) ?? '';
        $texte = trim($texte, '-');

        return $texte !== '' ? $texte : 'projet';
    }
}
