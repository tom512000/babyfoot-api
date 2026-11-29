<?php

namespace App\Ranking;

final class PointsCalculator
{
    /**
     * Rejoue un historique de matchs et calcule le bilan de chaque joueur.
     *
     * @param iterable<array{winners: list<string>, losers: list<string>}> $matches matchs chronologiques (identifiants des joueurs)
     * @param int $winPoints points par victoire
     * @param int $losePoints points par défaite
     * @return array<string, Standing> bilans indexés par joueur
     */
    public function compute(iterable $matches, int $winPoints, int $losePoints): array
    {
        $standings = [];

        foreach ($matches as $match) {
            foreach ($match['winners'] as $playerId) {
                ($standings[$playerId] ??= new Standing())->record(true, $winPoints);
            }
            foreach ($match['losers'] as $playerId) {
                ($standings[$playerId] ??= new Standing())->record(false, $losePoints);
            }
        }

        return $standings;
    }
}
