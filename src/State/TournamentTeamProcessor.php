<?php

namespace App\State;

use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\TournamentTeam;
use App\Tournament\TeamFormation;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<TournamentTeam, TournamentTeam|null> */
final class TournamentTeamProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private readonly ProcessorInterface $persistProcessor,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')] private readonly ProcessorInterface $removeProcessor,
    ) {
    }

    /**
     * Enregistre ou supprime une équipe d'un tournoi en brouillon.
     *
     * @param TournamentTeam $data équipe
     * @param Operation $operation opération
     * @param array<string, mixed> $uriVariables variables d'URI
     * @param array<string, mixed> $context contexte (previous_data)
     * @return TournamentTeam|null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $tournament = $data->getTournament();
        if (null !== $tournament && !$tournament->isDraft()) {
            throw new ConflictHttpException('Le tournoi a commencé : ses équipes ne peuvent plus changer.');
        }

        if ($operation instanceof DeleteOperationInterface) {
            return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
        }

        $previous = $context['previous_data'] ?? null;
        if ($previous instanceof TournamentTeam && $previous->getTournament() !== $tournament) {
            throw new UnprocessableEntityHttpException('Une équipe ne change pas de tournoi.');
        }
        if (TeamFormation::Random === $tournament?->getTeamFormation()) {
            throw new ConflictHttpException('Ce tournoi forme ses équipes au hasard : ajoutez des participants, les équipes seront tirées au lancement.');
        }

        if ('' === $data->getName()) {
            $data->setName($data->defaultName());
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
