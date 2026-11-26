<?php

namespace App\Service;

use App\Repository\UserRepository;
use App\Repository\VisiteRepository;

class ReferenceGeneratorService
{
    public function __construct(
        private readonly UserRepository  $userRepository,
        private readonly VisiteRepository $visiteRepository,
    ) {}

    public function generateVisiteReference(): string
    {
        do {
            $random = random_int(1000, 9999);
            $visites = $this->visiteRepository->count([]);
            $numero  = str_pad((string) ($visites + 1), 5, '0', STR_PAD_LEFT);
            $ref     = sprintf('VIS-%d-%s', $random, $numero);
        } while ($this->visiteRepository->findOneBy(['reference' => $ref]));

        return $ref;
    }

    public function generateAgentIdentifiant(): string
    {
        do {
            $random  = random_int(1000, 9999);
            $total   = $this->userRepository->count([]);
            $numero  = str_pad((string) ($total + 1), 3, '0', STR_PAD_LEFT);
            $id      = sprintf('ACC-%d-%s', $random, $numero);
        } while ($this->userRepository->findOneBy(['identifiantAcc' => $id]));

        return $id;
    }
}
