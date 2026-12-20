<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Isotope;
use App\Entity\Projet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux projets du portfolio.
 *
 * @extends ServiceEntityRepository<Projet>
 */
class ProjetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Projet::class);
    }

    /**
     * Projets publiés, filtrés éventuellement par catégorie.
     *
     * @return list<Projet>
     */
    public function trouverPublies(?Isotope $categorie = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.publie = :publie')
            ->setParameter('publie', true)
            ->orderBy('p.position', 'ASC')
            ->addOrderBy('p.dateCreation', 'DESC');

        if ($categorie !== null) {
            $qb->innerJoin('p.isotopes', 'c')
                ->andWhere('c.id = :categorie')
                ->setParameter('categorie', $categorie->getId());
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Nombre de projets publiés, tous confondus : compteur du bouton « Tous ».
     */
    public function compterPublies(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.publie = :publie')
            ->setParameter('publie', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Liste paginée pour le back-office.
     *
     * @return array{projets: Paginator<Projet>, total: int, pages: int, page: int}
     */
    public function paginer(int $page, int $parPage): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.isotopes', 'c')
            ->addSelect('c')
            ->orderBy('p.position', 'ASC')
            ->addOrderBy('p.dateCreation', 'DESC');

        $paginator = new Paginator($qb->getQuery());
        $total = count($paginator);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $page), $pages);

        $paginator->getQuery()
            ->setFirstResult(($page - 1) * $parPage)
            ->setMaxResults($parPage);

        return [
            'projets' => $paginator,
            'total' => $total,
            'pages' => $pages,
            'page' => $page,
        ];
    }

    /** Donne au prochain projet la position juste après les projets existants. */
    public function prochainePosition(): int
    {
        $maximum = $this->createQueryBuilder('p')
            ->select('MAX(p.position)')
            ->getQuery()
            ->getSingleScalarResult();

        return $maximum === null ? 1 : (int) $maximum + 1;
    }

    public function slugDejaUtilise(string $slug, ?int $idIgnore = null): bool
    {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.slug = :slug')
            ->setParameter('slug', $slug);

        if ($idIgnore !== null) {
            $qb->andWhere('p.id != :id')->setParameter('id', $idIgnore);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
