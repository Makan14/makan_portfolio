<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Isotope;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux isotopes partagés par les filtres des projets et certifications.
 *
 * @extends ServiceEntityRepository<Isotope>
 */
class IsotopeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Isotope::class);
    }

    /**
     * Tous les isotopes, dans l'ordre choisi dans l'espace privé.
     *
     * @return list<Isotope>
     */
    public function trouverOrdonnees(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.position', 'ASC')
            ->addOrderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Position à donner au prochain isotope créé : elle arrive en fin de
     * liste sans écraser l'ordre existant.
     */
    public function prochainePosition(): int
    {
        $maximum = $this->createQueryBuilder('c')
            ->select('MAX(c.position)')
            ->getQuery()
            ->getSingleScalarResult();

        return $maximum === null ? 1 : (int) $maximum + 1;
    }

    /**
     * Nombre de certifications associées à chaque catégorie partagée avec les projets.
     *
     * @return array<int, int> identifiant d’isotope => total
     */
    public function compterCertifications(): array
    {
        $resultats = $this->getEntityManager()->createQueryBuilder()
            ->select('i.id AS isotope, COUNT(DISTINCT c.id) AS total')
            ->from(Isotope::class, 'i')
            ->leftJoin('i.certifications', 'c')
            ->groupBy('i.id')
            ->getQuery()
            ->getArrayResult();

        $compteurs = [];
        foreach ($resultats as $ligne) {
            $compteurs[(int) $ligne['isotope']] = (int) $ligne['total'];
        }

        return $compteurs;
    }

    public function slugDejaUtilise(string $slug, ?int $idIgnore = null): bool
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.slug = :slug')
            ->setParameter('slug', $slug);

        if ($idIgnore !== null) {
            $qb->andWhere('c.id != :id')->setParameter('id', $idIgnore);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function nomDejaUtilise(string $nom, ?int $idIgnore = null): bool
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('LOWER(c.nom) = :nom')
            ->setParameter('nom', mb_strtolower(trim($nom)));

        if ($idIgnore !== null) {
            $qb->andWhere('c.id != :id')->setParameter('id', $idIgnore);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Nombre de projets publiés par isotope, pour les compteurs des filtres.
     *
     * @return array<int, int> identifiant d’isotope => total
     */
    public function compterProjetsPublies(): array
    {
        $resultats = $this->getEntityManager()->createQueryBuilder()
            ->select('c.id AS isotope, COUNT(p.id) AS total')
            ->from(Isotope::class, 'c')
            ->leftJoin('c.projets', 'p', 'WITH', 'p.publie = :publie')
            ->setParameter('publie', true)
            ->groupBy('c.id')
            ->getQuery()
            ->getArrayResult();

        $compteurs = [];
        foreach ($resultats as $ligne) {
            $compteurs[(int) $ligne['isotope']] = (int) $ligne['total'];
        }

        return $compteurs;
    }
}
