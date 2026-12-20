<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CertificationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;

/** Diplôme ou certification affiché dans le portfolio. */
#[ORM\Entity(repositoryClass: CertificationRepository::class)]
#[ORM\Table(name: 'certification')]
#[ORM\UniqueConstraint(name: 'uniq_certification_slug', columns: ['slug'])]
class Certification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'validation.le_titre_du_diplome_est_obligatoire')]
    #[Assert\Length(min: 2, max: 160)]
    private string $titre = '';

    #[ORM\Column(length: 180)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'validation.la_description_est_obligatoire')]
    #[Assert\Length(max: 2000)]
    private string $description = '';

    #[ORM\Column]
    #[Assert\Range(min: 1950, max: 2100)]
    private int $annee = 2026;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(message: 'validation.le_lien_du_diplome_doit_etre_valide', requireTld: true)]
    private ?string $lien = null;

    #[ORM\Column(length: 255)]
    private string $image = '';

    #[Assert\Image(
        maxSize: '6M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        mimeTypesMessage: 'validation.image_diplome_formats',
        maxSizeMessage: 'validation.image_diplome_taille'
    )]
    private ?File $fichierImage = null;

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column]
    private bool $publie = true;

    #[ORM\Column(options: ['default' => false])]
    private bool $estCertification = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    /** @var Collection<int, Isotope> */
    #[ORM\ManyToMany(targetEntity: Isotope::class, inversedBy: 'certifications')]
    #[ORM\JoinTable(name: 'certification_isotope')]
    #[ORM\OrderBy(['position' => 'ASC', 'nom' => 'ASC'])]
    private Collection $isotopes;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->isotopes = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = trim($titre); return $this; }
    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): static { $this->slug = $slug; return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = trim($description); return $this; }
    public function getAnnee(): int { return $this->annee; }
    public function setAnnee(int $annee): static { $this->annee = $annee; return $this; }
    public function getLien(): ?string { return $this->lien; }
    public function setLien(?string $lien): static { $this->lien = $lien !== null && trim($lien) !== '' ? trim($lien) : null; return $this; }
    public function getImage(): string { return $this->image; }
    public function setImage(string $image): static { $this->image = $image; return $this; }
    public function getFichierImage(): ?File { return $this->fichierImage; }
    public function setFichierImage(?File $fichierImage): static { $this->fichierImage = $fichierImage; return $this; }
    public function getPosition(): int { return $this->position; }
    public function setPosition(int $position): static { $this->position = $position; return $this; }
    public function isPublie(): bool { return $this->publie; }
    public function setPublie(bool $publie): static { $this->publie = $publie; return $this; }
    public function isEstCertification(): bool { return $this->estCertification; }
    public function setEstCertification(bool $estCertification): static { $this->estCertification = $estCertification; return $this; }
    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }

    /** @return Collection<int, Isotope> */
    public function getIsotopes(): Collection { return $this->isotopes; }

    /** @param iterable<Isotope> $isotopes */
    public function setIsotopes(iterable $isotopes): static
    {
        foreach ($this->isotopes->toArray() as $isotope) {
            $this->retirerIsotope($isotope);
        }
        foreach ($isotopes as $isotope) {
            $this->ajouterIsotope($isotope);
        }
        return $this;
    }

    public function ajouterIsotope(Isotope $isotope): static
    {
        if (!$this->isotopes->contains($isotope)) {
            $this->isotopes->add($isotope);
            $isotope->ajouterCertification($this);
        }
        return $this;
    }

    public function retirerIsotope(Isotope $isotope): static
    {
        if ($this->isotopes->removeElement($isotope)) {
            $isotope->retirerCertification($this);
        }
        return $this;
    }

    public function getNomsIsotopes(): string
    {
        return implode(', ', array_map(static fn (Isotope $isotope): string => $isotope->getNom(), $this->isotopes->toArray()));
    }

    public function getCheminImagePublic(): string
    {
        return 'uploads/diplomes/' . $this->image;
    }

    public static function genererSlug(string $texte): string
    {
        $texte = trim($texte);
        $texte = strtr($texte, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'œ' => 'oe',
            'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'É' => 'E', 'È' => 'E',
            'Ê' => 'E', 'Ë' => 'E', 'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O',
            'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Œ' => 'OE',
        ]);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($texte)) ?? '', '-');
        return $slug !== '' ? substr($slug, 0, 180) : 'diplome';
    }
}
