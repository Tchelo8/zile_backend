<?php

namespace App\Security\Voter;

use App\Entity\Habilitation;
use App\Entity\User;
use App\Repository\HabilitationRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droit de modifier la structure du bâtiment (étages, directions, bureaux) :
 *  - l'administration : toujours ;
 *  - un agent : seulement s'il a une habilitation "gestion_structure" active.
 * La consultation de la structure reste ouverte à tous les agents.
 */
class StructureVoter extends Voter
{
    public const GERER = 'GERER_STRUCTURE';

    public function __construct(
        private readonly HabilitationRepository $habilitationRepository,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::GERER;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$user->isActif()) {
            return false;
        }

        if ($user->getRole() === User::ROLE_ADMIN) {
            return true;
        }

        return $this->habilitationRepository->agentPossede($user, Habilitation::TYPE_GESTION_STRUCTURE);
    }
}
