<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée le compte chef de service (admin)',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface      $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Création du compte Chef de service');

        $nom      = $io->ask('Nom');
        $prenom   = $io->ask('Prénom');
        $email    = $io->ask('Email');
        $password = $io->askHidden('Mot de passe');

        // Vérification que l'email n'existe pas déjà
        $existing = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existing) {
            $io->error('Un compte avec cet email existe déjà.');
            return Command::FAILURE;
        }

        $user = new User();
        $user->setNom(strtoupper($nom));
        $user->setPrenom(ucfirst(strtolower($prenom)));
        $user->setEmail($email);
        $user->setRole(User::ROLE_ADMIN);
        $user->setActif(true);

        $hash = $this->hasher->hashPassword($user, $password);
        $user->setPassword($hash);

        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf(
            'Chef de service créé avec succès : %s %s (%s)',
            $user->getPrenom(),
            $user->getNom(),
            $user->getEmail()
        ));

        return Command::SUCCESS;
    }
}