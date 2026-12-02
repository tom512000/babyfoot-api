<?php

namespace App\State;

use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use App\Ranking\StatsUpdater;
use App\Security\CurrentActor;
use App\Tournament\TournamentProgress;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** @implements ProcessorInterface<GameMatch, GameMatch|null> */
final class GameMatchProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private readonly ProcessorInterface $persistProcessor,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')] private readonly ProcessorInterface $removeProcessor,
        private readonly EntityManagerInterface $em,
        private readonly StatsUpdater $stats,
        private readonly CurrentActor $actor,
        private readonly TournamentProgress $tournaments,
    ) {
    }

    /**
     * Enregistre ou supprime un match puis recalcule les modes concernés.
     *
     * @param GameMatch $data match
     * @param Operation $operation opération
     * @param array<string, mixed> $uriVariables variables d'URI
     * @param array<string, mixed> $context contexte (previous_data)
     * @return GameMatch|null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        /** @var list<GameMatchMode> $modes */
        $modes = [];
        $previous = $context['previous_data'] ?? null;
        if ($previous instanceof GameMatch && null !== $previous->getMode()) {
            $modes[] = $previous->getMode();
        }
        if (null !== $data->getMode() && !\in_array($data->getMode(), $modes, true)) {
            $modes[] = $data->getMode();
        }

        if ($operation instanceof Post) {
            $data->setCreatedBy($this->actor->describe());
        }

        $tournamentMatch = $data->getTournamentMatch();
        $delete = $operation instanceof DeleteOperationInterface;
        if (null !== $tournamentMatch && !$delete) {
            $this->tournaments->assertGameFits($tournamentMatch, $data);
        }

        return $this->em->wrapInTransaction(function () use ($data, $operation, $uriVariables, $context, $modes, $tournamentMatch, $delete) {
            $result = $delete
                ? $this->removeProcessor->process($data, $operation, $uriVariables, $context)
                : $this->persistProcessor->process($data, $operation, $uriVariables, $context);

            if (null !== $tournamentMatch) {
                if ($delete) {
                    $tournamentMatch->removeGame($data);
                }
                $this->tournaments->refresh($tournamentMatch);
                $this->em->flush();
            }

            foreach ($modes as $mode) {
                $this->stats->recomputeMode($mode);
            }

            return $result;
        });
    }
}
