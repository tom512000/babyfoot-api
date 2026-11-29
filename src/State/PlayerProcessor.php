<?php

namespace App\State;

use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Player;
use App\Security\CurrentActor;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** @implements ProcessorInterface<Player, Player|null> */
final class PlayerProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private readonly ProcessorInterface $persistProcessor,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')] private readonly ProcessorInterface $removeProcessor,
        private readonly CurrentActor $actor,
    ) {
    }

    /**
     * Réserve l'archivage aux admins et interdit de supprimer un joueur ayant joué.
     *
     * @param Player $data joueur
     * @param Operation $operation opération
     * @param array<string, mixed> $uriVariables variables d'URI
     * @param array<string, mixed> $context contexte (previous_data)
     * @return Player|null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($operation instanceof DeleteOperationInterface) {
            if ($data->hasPlayedMatches()) {
                throw new ConflictHttpException('Ce joueur a déjà joué des matchs : archivez-le (archived: true) plutôt que de le supprimer.');
            }

            return $this->removeProcessor->process($data, $operation, $uriVariables, $context);
        }

        $previous = $context['previous_data'] ?? null;
        $wasArchived = $previous instanceof Player ? $previous->isArchived() : false;
        if ($wasArchived !== $data->isArchived() && !$this->actor->isAdmin()) {
            throw new AccessDeniedHttpException('Seul un administrateur peut archiver ou réactiver un joueur.');
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
