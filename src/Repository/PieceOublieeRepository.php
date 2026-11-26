<?php

namespace App\Repository;

use App\Entity\PieceOubliee;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PieceOublieeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PieceOubliee::class);
    }

    public function findNonRecuperees(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.visite', 'v')
            ->leftJoin('v.visiteur', 'vis')
            ->leftJoin('p.rappels', 'r')
            ->addSelect('v', 'vis', 'r')
            ->where('p.recuperee = false')
            ->orderBy('p.dateOubli', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findPiecesARappelerAujourdhui(): array
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return $this->createQueryBuilder('p')
            ->leftJoin('p.visite', 'v')
            ->leftJoin('v.visiteur', 'vis')
            ->addSelect('v', 'vis')
            ->where('p.recuperee = false')
            ->andWhere('p.dateProchainRappel >= :today')
            ->andWhere('p.dateProchainRappel < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getResult();
    }

    public function search(string $query): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.visite', 'v')
            ->leftJoin('v.visiteur', 'vis')
            ->addSelect('v', 'vis')
            ->where('vis.nom LIKE :q')
            ->orWhere('vis.prenom LIKE :q')
            ->orWhere('vis.numeroPiece LIKE :q')
            ->orWhere('vis.numeroTelephone LIKE :q')
            ->andWhere('p.recuperee = false')
            ->setParameter('q', '%' . $query . '%')
            ->orderBy('p.dateOubli', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRecuperees(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.visite', 'v')
            ->leftJoin('v.visiteur', 'vis')
            ->leftJoin('p.rappels', 'r')
            ->addSelect('v', 'vis', 'r')
            ->where('p.recuperee = true')
            ->orderBy('p.dateRecuperation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countNonRecuperees(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.recuperee = false')
            ->getQuery()
            ->getSingleScalarResult();
    }
}