<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ReseauSocial;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux icônes de réseaux sociaux de l'en-tête.
 *
 * @extends ServiceEntityRepository<ReseauSocial>
 */
class ReseauSocialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReseauSocial::class);
    }

    public function prochainePosition(): int
    {
        $maximum = $this->createQueryBuilder('r')->select('MAX(r.position)')->getQuery()->getSingleScalarResult();

        return $maximum === null ? 1 : (int) $maximum + 1;
    }

    /** @return list<ReseauSocial> */
    public function trouverActifs(): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('r.position', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<ReseauSocial> */
    public function trouverTous(): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.position', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
