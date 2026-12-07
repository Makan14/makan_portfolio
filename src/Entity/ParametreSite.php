<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ParametreSiteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Textes modifiables de la page d'accueil.
 *
 * Une seule ligne existe en base : elle est créée automatiquement dès que
 * l'espace privé est ouvert, puis modifiée depuis le menu « Textes accueil ».
 */
#[ORM\Entity(repositoryClass: ParametreSiteRepository::class)]
#[ORM\Table(name: 'parametre_site')]
class ParametreSite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'validation.le_nom_affiche_est_obligatoire')]
    #[Assert\Length(max: 120)]
    private string $nomAffiche = 'Makan MACALOU';

    /** Couleur du titre principal. Le nom renvoie à une variable CSS : voir style.css. */
    #[ORM\Column(length: 20)]
    #[Assert\Choice(
        choices: ['defaut', 'orange', 'creme', 'gris', 'blanc'],
        message: 'validation.choisissez_une_couleur_dans_la_liste_proposee'
    )]
    private string $couleurTitre = 'defaut';

    /** Couleur de la partie accentuée du titre (« Full Stack »). */
    #[ORM\Column(length: 20)]
    #[Assert\Choice(
        choices: ['defaut', 'orange', 'creme', 'gris', 'blanc'],
        message: 'validation.choisissez_une_couleur_dans_la_liste_proposee'
    )]
    private string $couleurAccent = 'defaut';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'validation.le_titre_principal_est_obligatoire')]
    #[Assert\Length(max: 120)]
    private string $titrePrincipal = 'Développeur';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'validation.la_partie_accentuee_du_titre_est_obligatoire')]
    #[Assert\Length(max: 120)]
    private string $titreAccent = 'Full Stack';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'validation.le_sous_titre_est_obligatoire')]
    #[Assert\Length(max: 400)]
    private string $sousTitre = 'Je conçois et développe des applications web complètes, de l\'interface aux bases de données, avec Symfony, PHP et JavaScript.';

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'validation.le_libelle_du_bouton_est_obligatoire')]
    #[Assert\Length(max: 60)]
    private string $libelleBouton = 'Explore mon portfolio';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'validation.le_titre_de_la_section_projets_est_obligatoire')]
    private string $titreProjets = 'Projets';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'validation.le_titre_de_la_section_competences_est_obligatoire')]
    private string $titreCompetences = 'Compétences';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\Length(max: 300)]
    private string $introCompetences = 'Les technologies que j\'utilise au quotidien, du prototype à la mise en production.';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'validation.le_titre_de_la_section_contact_est_obligatoire')]
    private string $titreContact = 'Contact';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomAffiche(): string
    {
        return $this->nomAffiche;
    }

    public function setNomAffiche(string $nomAffiche): static
    {
        $this->nomAffiche = $nomAffiche;

        return $this;
    }

    public function getTitrePrincipal(): string
    {
        return $this->titrePrincipal;
    }

    public function setTitrePrincipal(string $titrePrincipal): static
    {
        $this->titrePrincipal = $titrePrincipal;

        return $this;
    }

    public function getTitreAccent(): string
    {
        return $this->titreAccent;
    }

    public function setTitreAccent(string $titreAccent): static
    {
        $this->titreAccent = $titreAccent;

        return $this;
    }

    public function getSousTitre(): string
    {
        return $this->sousTitre;
    }

    public function setSousTitre(string $sousTitre): static
    {
        $this->sousTitre = $sousTitre;

        return $this;
    }

    public function getLibelleBouton(): string
    {
        return $this->libelleBouton;
    }

    public function setLibelleBouton(string $libelleBouton): static
    {
        $this->libelleBouton = $libelleBouton;

        return $this;
    }

    public function getTitreProjets(): string
    {
        return $this->titreProjets;
    }

    public function setTitreProjets(string $titreProjets): static
    {
        $this->titreProjets = $titreProjets;

        return $this;
    }

    public function getTitreCompetences(): string
    {
        return $this->titreCompetences;
    }

    public function setTitreCompetences(string $titreCompetences): static
    {
        $this->titreCompetences = $titreCompetences;

        return $this;
    }

    public function getIntroCompetences(): string
    {
        return $this->introCompetences;
    }

    public function setIntroCompetences(string $introCompetences): static
    {
        $this->introCompetences = $introCompetences;

        return $this;
    }

    public function getTitreContact(): string
    {
        return $this->titreContact;
    }

    public function setTitreContact(string $titreContact): static
    {
        $this->titreContact = $titreContact;

        return $this;
    }

    public function getCouleurTitre(): string
    {
        return $this->couleurTitre;
    }

    public function setCouleurTitre(string $couleurTitre): static
    {
        $this->couleurTitre = $couleurTitre;

        return $this;
    }

    public function getCouleurAccent(): string
    {
        return $this->couleurAccent;
    }

    public function setCouleurAccent(string $couleurAccent): static
    {
        $this->couleurAccent = $couleurAccent;

        return $this;
    }

    /** Palette proposée dans l'espace privé : nom technique => libellé affiché. */
    public static function couleursDisponibles(): array
    {
        return [
            'defaut' => 'couleur.defaut',
            'orange' => 'couleur.orange',
            'creme' => 'couleur.creme',
            'gris' => 'couleur.gris',
            'blanc' => 'couleur.blanc',
        ];
    }
}
