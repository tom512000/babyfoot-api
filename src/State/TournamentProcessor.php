<?php

namespace App\State;

use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Tournament;
use App\Ranking\StatsUpdater;
use App\Tournament\TeamFormation;
use App\Repository\GameMatchRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** @implements ProcessorInterface<Tournament, Tournament|null> */
final class TournamentProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private readonly ProcessorInterface $persistProcessor,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')] private readonly ProcessorInterface $removeProcessor,
        private readonly EntityManagerInterface $em,
        private readonly StatsUpdater $stats,
        private readonly GameMatchRepository $games,
    ) {
    }

    /**
     * Enregistre ou supprime un tournoi ; la configuration est figée une fois lancé.
     *
     * @param Tournament $data tournoi
     * @param Operation $operation opération
     * @param array<string, mixed> $uriVariables variables d'URI
     * @param array<string, mixed> $context contexte (previous_data)
     * @return Tournament|null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($operation instanceof DeleteOperationInterface) {
            $games = $this->games->findForTournament($data);
            $recompute = $data->countsForRanking() && [] !== $games;

            return $this->em->wrapInTransaction(function () use ($data, $operation, $uriVariables, $context, $games, $recompute) {
                foreach ($games as $game) {
                    $this->em->remove($game);
                }
                $result = $this->removeProcessor->process($data, $operation, $uriVariables, $context);
                if ($recompute) {
                    $this->stats->recomputeMode($data->getMode());
                }

                return $result;
            });
        }

        $previous = $context['previous_data'] ?? null;
        $rankingChanged = false;
        if ($previous instanceof Tournament && !$previous->isDraft()) {
            $participants = $data->getParticipants();
            $locked = $previous->getMode() !== $data->getMode()
                || $previous->getFormat() !== $data->getFormat()
                || $previous->getTeamFormation() !== $data->getTeamFormation()
                || $previous->getBestOf() !== $data->getBestOf()
                || $previous->hasThirdPlaceMatch() !== $data->hasThirdPlaceMatch()
                || $previous->getGroupCount() !== $data->getGroupCount()
                || $previous->getQualifiersPerGroup() !== $data->getQualifiersPerGroup()
                || ($participants instanceof PersistentCollection && $participants->isDirty());
            if ($locked) {
                throw new ConflictHttpException('Le tournoi a commencé : seuls le nom, la description et la prise en compte dans le classement peuvent changer.');
            }
            $rankingChanged = $previous->countsForRanking() !== $data->countsForRanking();
        }
        if ($previous instanceof Tournament && $data->isDraft() && TeamFormation::Random === $data->getTeamFormation()) {
            $participants = $data->getParticipants();
            if (TeamFormation::Random !== $previous->getTeamFormation() || ($participants instanceof PersistentCollection && $participants->isDirty())) {
                foreach ($data->getTeams()->toArray() as $team) {
                    $data->getTeams()->removeElement($team);
                }
            }
        }

        return $this->em->wrapInTransaction(function () use ($data, $operation, $uriVariables, $context, $rankingChanged) {
            $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);
            if ($rankingChanged) {
                $this->stats->recomputeMode($data->getMode());
            }

            return $result;
        });
    }
}
