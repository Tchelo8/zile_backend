<?php

namespace App\Repository;

use App\Entity\Habilitation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class HabilitationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Habilitation::class);
    }

    /** Toutes les habilitations (actives puis terminées, les plus récentes d'abord). */
    public function findToutes(): array
    {
        return $this->createQueryBuilder('h')
            ->leftJoin('h.agent', 'a')
            ->addSelect('a')
            ->orderBy('h.terminee', 'ASC')
            ->addOrderBy('h.dateAttribution', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** Habilitations d'un agent donné. */
    public function findParAgent(User $agent): array
    {
        return $this->createQueryBuilder('h')
            ->where('h.agent = :agent')
            ->setParameter('agent', $agent)
            ->orderBy('h.terminee', 'ASC')
            ->addOrderBy('h.dateAttribution', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** Vrai si l'agent possède une habilitation active de ce type. */
    public function agentPossede(User $agent, string $type): bool
    {
        return (int) $this->createQueryBuilder('h')
            ->select('COUNT(h.id)')
            ->where('h.agent = :agent')
            ->andWhere('h.type = :type')
            ->andWhere('h.terminee = false')
            ->setParameter('agent', $agent)
            ->setParameter('type', $type)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
