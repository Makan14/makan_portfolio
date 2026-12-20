<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReseauSocialRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Icône cliquable affichée en haut à gauche de l'en-tête.
 *
 * L'icône est une image envoyée depuis l'espace privé et le lien est libre :
 * le propriétaire peut ajouter autant de réseaux qu'il le souhaite.
 */
#[ORM\Entity(repositoryClass: ReseauSocialRepository::class)]
#[ORM\Table(name: 'reseau_social')]
class ReseauSocial
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Nom du réseau, utilisé comme texte alternatif et comme titre. */
    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'validation.le_nom_du_reseau_est_obligatoire')]
    #[Assert\Length(max: 60)]
    private string $nom = '';

    #[ORM\Column(length: 80, unique: true)]
    private string $slug = '';

    /** Adresse ouverte au clic. */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'validation.le_lien_est_obligatoire')]
    #[Assert\Url(message: 'validation.le_lien_doit_etre_une_adresse_complete_par_exemple_h', requireTld: true)]
    private ?string $url = null;

    /** Nom du fichier image dans public/uploads/reseaux. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichier = null;

    /** Logo partagé depuis la bibliothèque Logos, si cette icône en provient. */
    #[ORM\OneToOne(targetEntity: Logo::class, inversedBy: 'reseauSocial')]
    #[ORM\JoinColumn(name: 'logo_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Logo $logo = null;

    /** Fichier envoyé depuis le formulaire, non enregistré en base. */
    #[Assert\File(
        maxSize: '4M',
        mimeTypes: ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml', 'application/pdf'],
        mimeTypesMessage: 'validation.envoyez_un_fichier_png_jpg_webp_svg_ou_pdf_de_4_mo_m',
        maxSizeMessage: 'validation.le_fichier_ne_doit_pas_depasser_4_mo'
    )]
    private ?File $fichierIcone = null;

    #[ORM\Column]
    private int $position = 0;

    /** Un réseau désactivé disparaît de l'en-tête sans être supprimé. */
    #[ORM\Column]
    private bool $actif = true;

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

    public static function genererSlug(string $texte): string
    {
        return Projet::genererSlug($texte);
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url;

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
        $this->logo?->setReseauSocial(null);
        $this->logo = $logo;
        $this->logo?->setReseauSocial($this);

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

    public function getFichierIcone(): ?File
    {
        return $this->fichierIcone;
    }

    public function setFichierIcone(?File $fichierIcone): static
    {
        $this->fichierIcone = $fichierIcone;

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

    /** Chemin utilisable dans un template Twig. */
    public function getCheminPublic(): ?string
    {
        if ($this->logo !== null) {
            return $this->logo->getCheminPublic();
        }

        return $this->fichier !== null && $this->fichier !== '' ? 'uploads/reseaux/' . $this->fichier : null;
    }
}
