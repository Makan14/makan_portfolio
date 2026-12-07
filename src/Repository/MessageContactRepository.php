<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MessageContact;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux messages du formulaire de contact.
 *
 * @extends ServiceEntityRepository<MessageContact>
 */
class MessageContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MessageContact::class);
    }

    /** @return list<MessageContact> */
    public function trouverRecents(int $limite = 50): array
    {
        return $this->createQueryBuilder('m')
            ->orderBy('m.dateEnvoi', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    public function compterNonLus(): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.lu = :lu')
            ->setParameter('lu', false)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
