<?php

namespace App\Filter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;

final class PlayerMatchFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * Filtre les matchs où le joueur est gagnant ou perdant.
     *
     * @param QueryBuilder $queryBuilder requête
     * @param QueryNameGeneratorInterface $queryNameGenerator générateur de paramètres
     * @param string $resourceClass ressource
     * @param Operation|null $operation opération
     * @param array<string, mixed> $context contexte (paramètre « player »)
     * @return void
     */
    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $value = ($context['parameter'] ?? null)?->getValue();
        if (!\is_string($value) || '' === $value) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $parameter = $queryNameGenerator->generateParameterName('player');

        $queryBuilder
            ->andWhere(\sprintf('(:%1$s MEMBER OF %2$s.winners OR :%1$s MEMBER OF %2$s.losers)', $parameter, $alias))
            ->setParameter($parameter, $value);
    }
}
