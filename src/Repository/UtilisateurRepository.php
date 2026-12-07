<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux comptes administrateur.
 *
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    /**
     * Indique s'il existe déjà un compte.
     *
     * L'inscription est bloquée dès qu'un compte existe : le portfolio
     * n'appartient qu'à une seule personne.
     */
    public function unCompteExiste(): bool
    {
        return $this->count([]) > 0;
    }

    public function trouverParEmail(string $email): ?Utilisateur
    {
        return $this->findOneBy(['email' => $email]);
    }
}
