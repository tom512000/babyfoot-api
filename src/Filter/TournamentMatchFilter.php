<?php

namespace App\Filter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;

final class TournamentMatchFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * Filtre les manches jouées dans un tournoi.
     *
     * @param QueryBuilder $queryBuilder requête
     * @param QueryNameGeneratorInterface $queryNameGenerator générateur de paramètres
     * @param string $resourceClass ressource
     * @param Operation|null $operation opération
     * @param array<string, mixed> $context contexte (paramètre « tournament »)
     * @return void
     */
    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $value = ($context['parameter'] ?? null)?->getValue();
        if (!\is_string($value) || '' === $value) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $join = $queryNameGenerator->generateJoinAlias('tournamentMatch');
        $parameter = $queryNameGenerator->generateParameterName('tournament');

        $queryBuilder
            ->innerJoin(\sprintf('%s.tournamentMatch', $alias), $join)
            ->andWhere(\sprintf('%s.tournament = :%s', $join, $parameter))
            ->setParameter($parameter, $value);
    }
}
