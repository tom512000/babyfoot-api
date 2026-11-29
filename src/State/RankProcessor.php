<?php

namespace App\State;

use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Rank;
use App\Ranking\StatsUpdater;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** @implements ProcessorInterface<Rank, Rank|null> */
final class RankProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private readonly ProcessorInterface $persistProcessor,
        #[Autowire(service: 'api_platform.doctrine.orm.state.remove_processor')] private readonly ProcessorInterface $removeProcessor,
        private readonly EntityManagerInterface $em,
        private readonly StatsUpdater $stats,
    ) {
    }

    /**
     * Enregistre ou supprime un rang puis réattribue les rangs.
     *
     * @param Rank $data rang
     * @param Operation $operation opération
     * @param array<string, mixed> $uriVariables variables d'URI
     * @param array<string, mixed> $context contexte
     * @return Rank|null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        return $this->em->wrapInTransaction(function () use ($data, $operation, $uriVariables, $context) {
            if ($operation instanceof DeleteOperationInterface) {
                foreach ($data->getPlayerStats() as $stat) {
                    $stat->setRank(null);
                }
                $result = $this->removeProcessor->process($data, $operation, $uriVariables, $context);
            } else {
                $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);
            }

            $this->stats->reassignRanks();

            return $result;
        });
    }
}
