<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }
        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function findByIdentifiantAcc(string $identifiant): ?User
    {
        return $this->findOneBy(['identifiantAcc' => $identifiant, 'actif' => true]);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email, 'actif' => true]);
    }

    public function findAllAgents(): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.role = :role')
            ->setParameter('role', User::ROLE_AGENT)
            ->orderBy('u.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findLastAccIdentifiant(int $year): ?string
    {
        $result = $this->createQueryBuilder('u')
            ->select('u.identifiantAcc')
            ->where('u.identifiantAcc LIKE :pattern')
            ->setParameter('pattern', 'ACC-' . $year . '-%')
            ->orderBy('u.identifiantAcc', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $result ? $result['identifiantAcc'] : null;
    }
}