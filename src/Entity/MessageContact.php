<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MessageContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Message envoyé depuis le formulaire de contact du site.
 */
#[ORM\Entity(repositoryClass: MessageContactRepository::class)]
#[ORM\Table(name: 'message_contact')]
class MessageContact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Assert\Length(max: 120)]
    private ?string $entreprise = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'validation.l_adresse_email_est_obligatoire')]
    #[Assert\Email(message: 'validation.cette_adresse_email_n_est_pas_valide')]
    private ?string $email = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    #[Assert\Regex(
        pattern: '/^[0-9+\s().-]{6,30}$/',
        message: 'validation.le_numero_de_telephone_contient_des_caracteres_non_a'
    )]
    private ?string $telephone = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'validation.l_objet_est_obligatoire')]
    #[Assert\Length(min: 3, max: 160)]
    private ?string $objet = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'validation.le_message_est_obligatoire')]
    #[Assert\Length(min: 10, max: 5000, minMessage: 'validation.le_message_doit_contenir_au_moins_limit_caracteres')]
    private ?string $message = null;

    /**
     * Référence publique du message, utilisée dans les URL du back-office.
     * Aucun identifiant numérique n'apparaît côté navigateur.
     */
    #[ORM\Column(name: 'reference', length: 32, unique: true)]
    private string $reference = '';

    #[ORM\Column]
    private bool $lu = false;

    #[ORM\Column]
    private bool $emailEnvoye = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateEnvoi;

    public function __construct()
    {
        $this->dateEnvoi = new \DateTimeImmutable();
        $this->reference = bin2hex(random_bytes(8));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntreprise(): ?string
    {
        return $this->entreprise;
    }

    public function setEntreprise(?string $entreprise): static
    {
        $this->entreprise = $entreprise;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email ?? '';
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getObjet(): string
    {
        return $this->objet ?? '';
    }

    public function setObjet(?string $objet): static
    {
        $this->objet = $objet;

        return $this;
    }

    public function getMessage(): string
    {
        return $this->message ?? '';
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function isLu(): bool
    {
        return $this->lu;
    }

    public function setLu(bool $lu): static
    {
        $this->lu = $lu;

        return $this;
    }

    public function isEmailEnvoye(): bool
    {
        return $this->emailEnvoye;
    }

    public function setEmailEnvoye(bool $emailEnvoye): static
    {
        $this->emailEnvoye = $emailEnvoye;

        return $this;
    }

    public function getDateEnvoi(): \DateTimeImmutable
    {
        return $this->dateEnvoi;
    }

    /**
     * Permet de fixer la date, notamment pour les données de démonstration.
     */
    public function setDateEnvoi(\DateTimeImmutable $dateEnvoi): static
    {
        $this->dateEnvoi = $dateEnvoi;

        return $this;
    }
}
