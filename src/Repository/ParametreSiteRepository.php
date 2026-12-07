<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ParametreSite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux textes de la page d'accueil.
 *
 * @extends ServiceEntityRepository<ParametreSite>
 */
class ParametreSiteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ParametreSite::class);
    }

    /**
     * Renvoie l'unique ligne de réglages, créée à la volée si besoin.
     *
     * Le site reste ainsi affichable même sur une base vide.
     */
    public function obtenir(): ParametreSite
    {
        $parametre = $this->findOneBy([], ['id' => 'ASC']);

        if ($parametre === null) {
            $parametre = new ParametreSite();
            $this->getEntityManager()->persist($parametre);
            $this->getEntityManager()->flush();
        }

        return $parametre;
    }
}
