<?php

namespace App\Repository;

use App\Entity\RappelPiece;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class RappelPieceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RappelPiece::class);
    }

    public function findByPieceOubliee(int $pieceOublieeId): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.agent', 'a')
            ->addSelect('a')
            ->where('r.pieceOubliee = :id')
            ->setParameter('id', $pieceOublieeId)
            ->orderBy('r.dateRappel', 'DESC')
            ->getQuery()
            ->getResult();
    }
}