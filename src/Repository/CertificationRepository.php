<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Certification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** Accès aux diplômes et certifications affichés sur l'accueil. */
class CertificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Certification::class);
    }

    /** @return list<Certification> */
    public function trouverAffichees(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.isotopes', 'i')->addSelect('i')
            ->orderBy('c.position', 'ASC')->addOrderBy('c.annee', 'DESC')->addOrderBy('c.id', 'DESC')
            ->getQuery()->getResult();
    }

    /** @return list<Certification> */
    public function trouverTous(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.isotopes', 'i')->addSelect('i')
            ->orderBy('c.position', 'ASC')->addOrderBy('c.annee', 'DESC')->addOrderBy('c.id', 'DESC')
            ->getQuery()->getResult();
    }

    public function prochainePosition(): int
    {
        $maximum = $this->createQueryBuilder('c')->select('MAX(c.position)')->getQuery()->getSingleScalarResult();
        return $maximum === null ? 1 : (int) $maximum + 1;
    }

    public function compterAffichees(): int
    {
        return (int) $this->createQueryBuilder('c')->select('COUNT(c.id)')
            ->getQuery()->getSingleScalarResult();
    }

    /** @return array<int, int> identifiant d'isotope => nombre de certifications */
    public function compterParIsotope(): array
    {
        $lignes = $this->getEntityManager()->createQueryBuilder()
            ->select('i.id AS isotope, COUNT(DISTINCT c.id) AS total')
            ->from(\App\Entity\Isotope::class, 'i')
            ->leftJoin('i.certifications', 'c')
            ->groupBy('i.id')->getQuery()->getArrayResult();

        $compteurs = [];
        foreach ($lignes as $ligne) {
            $compteurs[(int) $ligne['isotope']] = (int) $ligne['total'];
        }
        return $compteurs;
    }

    public function slugDejaUtilise(string $slug, ?int $idIgnore = null): bool
    {
        $qb = $this->createQueryBuilder('c')->select('COUNT(c.id)')->andWhere('c.slug = :slug')->setParameter('slug', $slug);
        if ($idIgnore !== null) {
            $qb->andWhere('c.id != :id')->setParameter('id', $idIgnore);
        }
        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
