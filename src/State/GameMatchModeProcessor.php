<?php

namespace App\State;

use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\GameMatchMode;
use App\Ranking\StatsUpdater;
use App\Repository\GameMatchRepository;
use App\Repository\TournamentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** @implements ProcessorInterface<GameMatchMode, GameMatchMode|null> */
final class GameMatchModeProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private readonly ProcessorInterface $persistProcessor,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')] private readonly ProcessorInterface $removeProcessor,
        private readonly EntityManagerInterface $em,
        private readonly GameMatchRepository $matches,
        private readonly StatsUpdater $stats,
        private readonly TournamentRepository $tournaments,
    ) {
    }

    /**
     * Protège les modes ayant des matchs et recalcule si le barème change.
     *
     * @param GameMatchMode $data mode
     * @param Operation $operation opération
     * @param array<string, mixed> $uriVariables variables d'URI
     * @param array<string, mixed> $context contexte (previous_data)
     * @return GameMatchMode|null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $hasMatches = null !== $data->getId() && $this->matches->countForMode($data) > 0;

        if ($operation instanceof DeleteOperationInterface) {
            if ($hasMatches) {
                throw new ConflictHttpException('Impossible de supprimer un mode qui contient des matchs.');
            }
            if ($this->tournaments->countForMode($data) > 0) {
                throw new ConflictHttpException('Impossible de supprimer un mode utilisé par un tournoi.');
            }

            return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
        }

        $previous = $context['previous_data'] ?? null;
        $pointsChanged = false;
        if ($previous instanceof GameMatchMode) {
            if ($hasMatches && $previous->getTeamPlayerNumber() !== $data->getTeamPlayerNumber()) {
                throw new ConflictHttpException('Le nombre de joueurs par équipe ne peut plus changer : des matchs existent déjà dans ce mode.');
            }
            $pointsChanged = $previous->getWinPoints() !== $data->getWinPoints()
                || $previous->getLosePoints() !== $data->getLosePoints();
        }

        return $this->em->wrapInTransaction(function () use ($data, $operation, $uriVariables, $context, $pointsChanged) {
            $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);
            if ($pointsChanged) {
                $this->stats->recomputeMode($data);
            }

            return $result;
        });
    }
}
