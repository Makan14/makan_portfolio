<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Projet;
use App\Enum\CategorieProjet;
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
    public function trouverPublies(?CategorieProjet $categorie = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.publie = :publie')
            ->setParameter('publie', true)
            ->orderBy('p.position', 'ASC')
            ->addOrderBy('p.dateCreation', 'DESC');

        if ($categorie !== null) {
            $qb->andWhere('p.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Nombre de projets publiés par catégorie, pour les compteurs des filtres.
     *
     * @return array<string, int>
     */
    public function compterParCategorie(): array
    {
        $resultats = $this->createQueryBuilder('p')
            ->select('p.categorie AS categorie, COUNT(p.id) AS total')
            ->andWhere('p.publie = :publie')
            ->setParameter('publie', true)
            ->groupBy('p.categorie')
            ->getQuery()
            ->getArrayResult();

        $compteurs = array_fill_keys(CategorieProjet::valeurs(), 0);
        foreach ($resultats as $ligne) {
            $cle = $ligne['categorie'] instanceof CategorieProjet ? $ligne['categorie']->value : (string) $ligne['categorie'];
            $compteurs[$cle] = (int) $ligne['total'];
        }

        return $compteurs;
    }

    /**
     * Liste paginée pour le back-office.
     *
     * @return array{projets: Paginator<Projet>, total: int, pages: int, page: int}
     */
    public function paginer(int $page, int $parPage): array
    {
        $qb = $this->createQueryBuilder('p')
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
