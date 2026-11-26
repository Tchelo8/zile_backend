<?php

namespace App\Repository;

use App\Entity\Visite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class VisiteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Visite::class);
    }

    public function findTodayVisites(): array
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return $this->createQueryBuilder('v')
            ->leftJoin('v.visiteur', 'vis')
            ->leftJoin('v.destinations', 'd')
            ->leftJoin('d.direction', 'dir')
            ->leftJoin('d.etage', 'e')
            ->leftJoin('d.bureau', 'b')
            ->leftJoin('v.pieceOubliee', 'p')
            ->addSelect('vis', 'd', 'dir', 'e', 'b', 'p')
            ->where('v.createdAt >= :today')
            ->andWhere('v.createdAt < :tomorrow')
            ->andWhere('v.isDeleted = false')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->orderBy('v.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAllVisites(): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.visiteur', 'vis')
            ->leftJoin('v.destinations', 'd')
            ->leftJoin('d.direction', 'dir')
            ->leftJoin('d.etage', 'e')
            ->leftJoin('d.bureau', 'b')
            ->leftJoin('v.pieceOubliee', 'p')
            ->addSelect('vis', 'd', 'dir', 'e', 'b', 'p')
            ->andWhere('v.isDeleted = false')
            ->orderBy('v.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByReference(string $reference): ?Visite
    {
        return $this->findOneBy(['reference' => $reference]);
    }

    public function findVisitesEnCours(): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.visiteur', 'vis')
            ->addSelect('vis')
            ->where('v.statut = :statut')
            ->andWhere('v.isDeleted = false')
            ->setParameter('statut', Visite::STATUT_EN_COURS)
            ->orderBy('v.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countTodayVisites(): int
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.createdAt >= :today')
            ->andWhere('v.createdAt < :tomorrow')
            ->andWhere('v.isDeleted = false')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countByDirectionToday(): array
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return $this->createQueryBuilder('v')
            ->select('dir.nom as direction', 'COUNT(vd.id) as nbVisites')
            ->leftJoin('v.destinations', 'vd')
            ->leftJoin('vd.direction', 'dir')
            ->where('v.createdAt >= :today')
            ->andWhere('v.createdAt < :tomorrow')
            ->andWhere('v.isDeleted = false')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->groupBy('dir.id')
            ->orderBy('nbVisites', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findVisitesParJour(int $nbJours = 30): array
    {
        $depuis = new \DateTimeImmutable('-' . $nbJours . ' days');

        return $this->createQueryBuilder('v')
            ->select("DATE(v.createdAt) as jour", 'COUNT(v.id) as nbVisites')
            ->where('v.createdAt >= :depuis')
            ->andWhere('v.isDeleted = false')
            ->setParameter('depuis', $depuis)
            ->groupBy('jour')
            ->orderBy('jour', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findVisitesEnCoursNonCloturees(): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.pieceOubliee', 'p')
            ->where('v.statut = :statut')
            ->andWhere('p.id IS NULL')
            ->andWhere('v.isDeleted = false')
            ->setParameter('statut', Visite::STATUT_EN_COURS)
            ->getQuery()
            ->getResult();
    }

    public function findVisitesSansReferenceClotureJour(): array
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return $this->createQueryBuilder('v')
            ->leftJoin('v.pieceOubliee', 'p')
            ->where('v.createdAt >= :today')
            ->andWhere('v.createdAt < :tomorrow')
            ->andWhere('p.id IS NULL')
            ->andWhere('v.isDeleted = false')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getResult();
    }
}