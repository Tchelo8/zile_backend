<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AgentService
{
    public function __construct(
        private readonly EntityManagerInterface      $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly UserRepository              $userRepository,
        private readonly ReferenceGeneratorService   $referenceGenerator,
    ) {}

    public function creerAgent(string $nom, string $prenom, string $motDePasse): User
    {
        $agent = new User();
        $agent->setNom(strtoupper($nom));
        $agent->setPrenom(ucfirst(strtolower($prenom)));
        $agent->setRole(User::ROLE_AGENT);
        $agent->setActif(true);

        $identifiant = $this->referenceGenerator->generateAgentIdentifiant();
        $agent->setIdentifiantAcc($identifiant);

        $hash = $this->hasher->hashPassword($agent, $motDePasse);
        $agent->setPassword($hash);

        $this->em->persist($agent);
        $this->em->flush();

        return $agent;
    }

    public function desactiverAgent(User $agent): void
    {
        $agent->setActif(false);
        $this->em->flush();
    }

    public function activerAgent(User $agent): void
    {
        $agent->setActif(true);
        $this->em->flush();
    }

    public function modifierMotDePasse(User $agent, string $ancienMotDePasse, string $nouveauMotDePasse): void
    {
        if (!$this->hasher->isPasswordValid($agent, $ancienMotDePasse)) {
            throw new \InvalidArgumentException('Mot de passe actuel incorrect.');
        }
        $hash = $this->hasher->hashPassword($agent, $nouveauMotDePasse);
        $agent->setPassword($hash);
        $this->em->flush();
    }

    /**
     * Réinitialisation par l'administration (agent ayant oublié son mot de passe) :
     * l'ancien mot de passe n'est pas demandé.
     */
    public function reinitialiserMotDePasse(User $agent, string $nouveauMotDePasse): void
    {
        if (mb_strlen($nouveauMotDePasse) < 6) {
            throw new \InvalidArgumentException('Le mot de passe doit contenir au moins 6 caractères.');
        }
        $agent->setPassword($this->hasher->hashPassword($agent, $nouveauMotDePasse));
        $this->em->flush();
    }

    public function listerAgents(): array
    {
        return $this->userRepository->findAllAgents();
    }
}
