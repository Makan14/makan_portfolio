<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\LienNavigation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux liens de la barre de navigation.
 *
 * @extends ServiceEntityRepository<LienNavigation>
 */
class LienNavigationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LienNavigation::class);
    }

    /** Donne au prochain lien la position juste après les liens existants. */
    public function prochainePosition(): int
    {
        $maximum = $this->createQueryBuilder('l')
            ->select('MAX(l.position)')
            ->getQuery()
            ->getSingleScalarResult();

        return $maximum === null ? 1 : (int) $maximum + 1;
    }

    /** @return list<LienNavigation> */
    public function trouverActifs(): array
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('l.position', 'ASC')
            ->addOrderBy('l.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<LienNavigation> */
    public function trouverTous(): array
    {
        return $this->createQueryBuilder('l')
            ->orderBy('l.position', 'ASC')
            ->addOrderBy('l.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
