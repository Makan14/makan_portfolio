<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Logo;
use App\Enum\CategorieLogo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux logos des compétences.
 *
 * @extends ServiceEntityRepository<Logo>
 */
class LogoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Logo::class);
    }

    /**
     * Position à donner au prochain logo créé depuis une fiche compétence :
     * il se place ainsi à la fin de la liste, sans écraser l'ordre existant.
     */
    public function prochainePosition(?CategorieLogo $categorie = null): int
    {
        $requete = $this->createQueryBuilder('l')->select('MAX(l.position)');
        if ($categorie !== null) {
            $requete->andWhere('l.categorie = :categorie')->setParameter('categorie', $categorie);
        }
        $maximum = $requete->getQuery()->getSingleScalarResult();

        return $maximum === null ? 1 : (int) $maximum + 1;
    }

    /**
     * Fichiers de l'écran Logos, éventuellement limités à une catégorie.
     *
     * @return list<Logo>
     */
    public function trouverOrdonnes(): array
    {
        return $this->trouverParCategorie(null);
    }

    /** @return list<Logo> */
    public function trouverParCategorie(?CategorieLogo $categorie): array
    {
        $requete = $this->createQueryBuilder('l')
            ->orderBy('l.categorie', 'ASC')
            ->addOrderBy('l.position', 'ASC')
            ->addOrderBy('l.id', 'ASC');

        if ($categorie !== null) {
            $requete->andWhere('l.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        return $requete->getQuery()->getResult();
    }

    /**
     * Nombre de fichiers par catégorie, pour les onglets de l'écran Logos.
     *
     * @return array<string, int> valeur de la catégorie => nombre
     */
    public function compterParCategorie(): array
    {
        $lignes = $this->createQueryBuilder('l')
            ->select('l.categorie AS categorie, COUNT(l.id) AS total')
            ->groupBy('l.categorie')
            ->getQuery()
            ->getArrayResult();

        $compteurs = [];
        foreach (CategorieLogo::cases() as $categorie) {
            $compteurs[$categorie->value] = 0;
        }

        foreach ($lignes as $ligne) {
            $valeur = $ligne['categorie'] instanceof CategorieLogo ? $ligne['categorie']->value : (string) $ligne['categorie'];
            $compteurs[$valeur] = (int) $ligne['total'];
        }

        return $compteurs;
    }
}
