<?php

namespace App\Repository;

use App\Entity\Visiteur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class VisiteurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Visiteur::class);
    }

    public function findByNumeroPiece(string $numeroPiece): ?Visiteur
    {
        return $this->findOneBy(['numeroPiece' => $numeroPiece]);
    }

    public function search(string $query): array
    {
        return $this->createQueryBuilder('v')
            ->where('LOWER(v.nom) LIKE :q')
            ->orWhere('LOWER(v.prenom) LIKE :q')
            ->orWhere('LOWER(v.numeroPiece) LIKE :q')
            ->orWhere('LOWER(v.numeroTelephone) LIKE :q')
            ->setParameter('q', '%' . strtolower($query) . '%')
            ->orderBy('v.nom', 'ASC')
            ->setMaxResults(20)
            ->getQuery()
            ->getResult();
    }

    public function countAllVisiteurs(): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}