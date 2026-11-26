<?php

namespace App\Repository;

use App\Entity\Bureau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class BureauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Bureau::class);
    }

    public function findByDirection(int $directionId): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.etage', 'e')
            ->addSelect('e')
            ->where('b.direction = :directionId')
            ->andWhere('b.actif = true')
            ->setParameter('directionId', $directionId)
            ->orderBy('b.type', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByDirectionAndEtage(int $directionId, int $etageId): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.direction = :directionId')
            ->andWhere('b.etage = :etageId')
            ->andWhere('b.actif = true')
            ->setParameter('directionId', $directionId)
            ->setParameter('etageId', $etageId)
            ->orderBy('b.type', 'ASC')
            ->getQuery()
            ->getResult();
    }
}