<?php

namespace App\Ranking;

use App\Entity\Rank;

final class RankResolver
{
    /** @var list<Rank> */
    private array $ranks;

    /** @param iterable<Rank> $ranks */
    public function __construct(iterable $ranks)
    {
        $ranks = [...$ranks];
        usort($ranks, static fn (Rank $a, Rank $b) => $a->getMinPoints() <=> $b->getMinPoints());
        $this->ranks = $ranks;
    }

    /**
     * Rang au palier le plus haut atteint, ou le plus bas rang.
     *
     * @param int $points points du joueur
     * @return Rank|null null si aucun rang n'existe
     */
    public function resolve(int $points): ?Rank
    {
        $resolved = $this->ranks[0] ?? null;

        foreach ($this->ranks as $rank) {
            if ($rank->getMinPoints() > $points) {
                break;
            }
            $resolved = $rank;
        }

        return $resolved;
    }
}
