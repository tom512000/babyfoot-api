<?php

namespace App\Tournament;

use App\Entity\Tournament;
use App\Entity\TournamentMatch;
use App\Entity\TournamentTeam;

final class RoundRobinGenerator
{
    /**
     * Crée un championnat : chaque équipe rencontre une fois chacune des autres, par journées.
     *
     * @param Tournament $tournament tournoi
     * @param list<TournamentTeam> $teams équipes
     * @param MatchStage $stage phase des rencontres
     * @return list<TournamentMatch>
     */
    public function generate(Tournament $tournament, array $teams, MatchStage $stage = MatchStage::League): array
    {
        $slots = $teams;
        if (1 === \count($slots) % 2) {
            $slots[] = null;
        }
        $count = \count($slots);

        $matches = [];
        for ($round = 1; $round < $count; ++$round) {
            $position = 0;
            for ($index = 0; $index < intdiv($count, 2); ++$index) {
                $home = $slots[$index];
                $away = $slots[$count - 1 - $index];
                if (null === $home || null === $away) {
                    continue;
                }
                $match = new TournamentMatch($tournament, $stage, $round, $position++);
                $match->place('a', $home);
                $match->place('b', $away);
                $matches[] = $match;
            }
            $slots = [$slots[0], $slots[$count - 1], ...\array_slice($slots, 1, $count - 2)];
        }

        return $matches;
    }
}
