<?php

namespace App\Repository;

use App\Entity\Direction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DirectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Direction::class);
    }

    public function findAllActives(): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.etages', 'e')
            ->leftJoin('d.bureaux', 'b')
            ->addSelect('e', 'b')
            ->where('d.actif = true')
            ->orderBy('d.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findWithEtagesAndBureaux(int $id): ?Direction
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.etages', 'e')
            ->leftJoin('d.bureaux', 'b')
            ->leftJoin('b.etage', 'be')
            ->addSelect('e', 'b', 'be')
            ->where('d.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findTopDirections(int $limit = 5): array
    {
        return $this->createQueryBuilder('d')
            ->select('d.nom', 'COUNT(vd.id) as nbVisites')
            ->leftJoin('d.visiteDestinations', 'vd')
            ->where('d.actif = true')
            ->groupBy('d.id')
            ->orderBy('nbVisites', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}