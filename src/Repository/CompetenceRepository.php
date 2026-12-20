<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Competence;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux blocs de compétences.
 *
 * @extends ServiceEntityRepository<Competence>
 */
class CompetenceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Competence::class);
    }

    /** Donne au prochain bloc la position juste après les blocs existants. */
    public function prochainePosition(): int
    {
        $maximum = $this->createQueryBuilder('c')
            ->select('MAX(c.position)')
            ->getQuery()
            ->getSingleScalarResult();

        return $maximum === null ? 1 : (int) $maximum + 1;
    }

    /** @return list<Competence> */
    public function trouverOrdonnees(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.position', 'ASC')
            ->addOrderBy('c.dateCreation', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
