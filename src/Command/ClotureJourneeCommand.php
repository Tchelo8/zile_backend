<?php

namespace App\Command;

use App\Service\PieceOublieeService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:cloture-journee',
    description: 'Clôture la journée et marque les pièces non récupérées comme oubliées',
)]
class ClotureJourneeCommand extends Command
{
    public function __construct(
        private readonly PieceOublieeService $pieceOublieeService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Clôture de journée — Application Accueil');

        $count = $this->pieceOublieeService->cloturerJournee();

        if ($count === 0) {
            $io->success('Aucune pièce oubliée détectée aujourd\'hui.');
        } else {
            $io->warning(sprintf('%d pièce(s) marquée(s) comme oubliée(s).', $count));
        }

        return Command::SUCCESS;
    }
}