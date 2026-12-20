<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CategorieLogo;
use App\Repository\LogoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Logo affiché sous un bloc de compétences.
 *
 * Chaque logo est envoyé depuis l'espace privé : le fichier est stocké dans
 * public/uploads/logos et son nom aléatoire est conservé en base.
 * Aucune icône n'est codée en dur dans les templates.
 */
#[ORM\Entity(repositoryClass: LogoRepository::class)]
#[ORM\Table(name: 'logo')]
class Logo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Nom affiché à droite du logo, par exemple « Symfony ». */
    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'validation.le_nom_du_logo_est_obligatoire')]
    #[Assert\Length(min: 1, max: 60)]
    private string $nom = '';

    /**
     * Identifiant lisible utilisé dans les URL du back-office.
     * Unicité garantie par le contrôleur à l'enregistrement.
     */
    #[ORM\Column(length: 80, unique: true)]
    private string $slug = '';

    /**
     * Partie du site à laquelle ce fichier est destiné.
     *
     * Les fichiers sont rangés dans un sous-dossier par catégorie et les
     * formats acceptés dépendent de celle-ci.
     */
    #[ORM\Column(length: 30, options: ['default' => 'competences'])]
    private CategorieLogo $categorie = CategorieLogo::COMPETENCES;

    /** Adresse associée à une icône de réseau social. */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(message: 'validation.le_lien_doit_etre_une_adresse_complete_par_exemple_h', requireTld: true)]
    private ?string $url = null;

    /** Nom du fichier image dans le dossier de la catégorie. */
    #[ORM\Column(name: 'fichier', length: 255, nullable: true)]
    private ?string $fichier = null;

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Fichier envoyé depuis le formulaire, non enregistré en base :
     * le service EnvoiImage le déplace puis renvoie son nouveau nom.
     */
    #[Assert\File(
        maxSize: '8M',
        mimeTypes: [
            'image/png',
            'image/jpeg',
            'image/webp',
            'image/svg+xml',
            'application/pdf',
            'application/x-pdf',
            'application/octet-stream',
        ],
        mimeTypesMessage: 'validation.format_projets',
        maxSizeMessage: 'validation.taille_projets'
    )]
    private ?File $fichierLogo = null;

    #[ORM\Column]
    private int $position = 0;

    /**
     * Blocs de compétences qui affichent ce logo.
     *
     * @var Collection<int, Competence>
     */
    #[ORM\ManyToMany(targetEntity: Competence::class, mappedBy: 'logos')]
    private Collection $competences;

    /** @var Collection<int, Projet> */
    #[ORM\OneToMany(targetEntity: Projet::class, mappedBy: 'logo')]
    private Collection $projets;

    #[ORM\OneToOne(targetEntity: ReseauSocial::class, mappedBy: 'logo')]
    private ?ReseauSocial $reseauSocial = null;

    public function __construct()
    {
        $this->competences = new ArrayCollection();
        $this->projets = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return Collection<int, Competence> */
    public function getCompetences(): Collection
    {
        return $this->competences;
    }

    /** @return Collection<int, Projet> */
    public function getProjets(): Collection
    {
        return $this->projets;
    }

    public function ajouterCompetence(Competence $competence): void
    {
        if (!$this->competences->contains($competence)) {
            $this->competences->add($competence);
        }
    }

    public function retirerCompetence(Competence $competence): void
    {
        $this->competences->removeElement($competence);
    }

    public function ajouterProjet(Projet $projet): void
    {
        if (!$this->projets->contains($projet)) {
            $this->projets->add($projet);
        }
    }

    public function retirerProjet(Projet $projet): void
    {
        $this->projets->removeElement($projet);
    }

    public function setReseauSocial(?ReseauSocial $reseauSocial): void
    {
        $this->reseauSocial = $reseauSocial;
    }

    public function getReseauSocial(): ?ReseauSocial
    {
        return $this->reseauSocial;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        if ($this->slug === '') {
            $this->slug = self::genererSlug($nom);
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
     * Construit un slug à partir du nom affiché.
     */
    public static function genererSlug(string $texte): string
    {
        return Projet::genererSlug($texte);
    }

    public function getCategorie(): CategorieLogo
    {
        return $this->categorie;
    }

    public function setCategorie(CategorieLogo $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getFichier(): ?string
    {
        return $this->fichier;
    }

    public function setFichier(?string $fichier): static
    {
        $this->fichier = $fichier;

        return $this;
    }

    public function getFichierLogo(): ?File
    {
        return $this->fichierLogo;
    }

    public function setFichierLogo(?File $fichierLogo): static
    {
        $this->fichierLogo = $fichierLogo;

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

    /**
     * Chemin utilisable dans un template Twig.
     */
    /**
     * Chemin public du fichier, dans le sous-dossier de sa catégorie.
     *
     * Les fichiers déjà envoyés (anciens, dans uploads/logos) restent
     * affichés : le chemin d'origine est conservé tant que le fichier n'a
     * pas été déplacé par la migration.
     */
    public function getCheminPublic(): ?string
    {
        if ($this->fichier === null || $this->fichier === '') {
            return null;
        }

        return 'uploads/' . $this->categorie->dossier() . '/' . $this->fichier;
    }
}
