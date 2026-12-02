<?php

namespace App\Tournament;

use App\Entity\Tournament;
use App\Entity\TournamentMatch;
use App\Entity\TournamentTeam;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class DoubleEliminationGenerator
{
    public function __construct(
        private readonly BracketGenerator $bracket,
        private readonly TournamentProgress $progress,
    ) {
    }

    /**
     * Crée le tableau principal, le tableau des perdants et la grande finale.
     *
     * @param Tournament $tournament tournoi
     * @param list<TournamentTeam> $teams équipes de la plus forte à la plus faible
     * @return list<TournamentMatch>
     */
    public function generate(Tournament $tournament, array $teams): array
    {
        if (\count($teams) < 3) {
            throw new ConflictHttpException('La double élimination demande au moins 3 équipes.');
        }

        ['matches' => $winners, 'slots' => $slots] = $this->bracket->build($tournament, \count($teams), false);
        foreach ($slots as $index => [$match, $slot]) {
            $this->progress->placeEntry($match, $slot, $teams[$index]);
        }

        /** @var array<int, list<TournamentMatch>> $main */
        $main = [];
        foreach ($winners as $match) {
            $main[$match->getRound()][$match->getPosition()] = $match;
        }
        $rounds = \count($main);

        /** @var array<int, list<TournamentMatch>> $losers */
        $losers = [];
        $count = \count($main[1]);
        for ($round = 1; $round <= 2 * ($rounds - 1); ++$round) {
            $count = 1 === $round ? intdiv(\count($main[1]), 2) : (0 === $round % 2 ? $count : intdiv($count, 2));
            for ($position = 0; $position < $count; ++$position) {
                $losers[$round][$position] = new TournamentMatch($tournament, MatchStage::Losers, $round, $position);
            }
        }

        foreach ($losers as $round => $list) {
            foreach ($list as $position => $match) {
                if (1 === $round) {
                    $main[1][2 * $position]->feedLoserTo($match, 'a');
                    $main[1][2 * $position + 1]->feedLoserTo($match, 'b');
                } elseif (0 === $round % 2) {
                    $drop = intdiv($round, 2) + 1;
                    $reversed = 1 === intdiv($round, 2) % 2;
                    $losers[$round - 1][$position]->feedWinnerTo($match, 'a');
                    $main[$drop][$reversed ? \count($list) - 1 - $position : $position]->feedLoserTo($match, 'b');
                } else {
                    $losers[$round - 1][2 * $position]->feedWinnerTo($match, 'a');
                    $losers[$round - 1][2 * $position + 1]->feedWinnerTo($match, 'b');
                }
            }
        }

        $grandFinal = new TournamentMatch($tournament, MatchStage::GrandFinal, $rounds + 1, 0);
        $main[$rounds][0]->feedWinnerTo($grandFinal, 'a');
        $losers[2 * ($rounds - 1)][0]->feedWinnerTo($grandFinal, 'b');

        foreach ($losers[1] as $position => $match) {
            $empty = (int) $main[1][2 * $position]->isBye() + (int) $main[1][2 * $position + 1]->isBye();
            if (2 === $empty) {
                $main[1][2 * $position]->stopFeedingLoser();
                $main[1][2 * $position + 1]->stopFeedingLoser();
                $tournament->getMatches()->removeElement($match);
                $losers[2][$position]->markBye(null);
                unset($losers[1][$position]);
            } elseif (1 === $empty) {
                $match->markBye(null);
            }
        }

        $matches = $winners;
        foreach ($losers as $list) {
            array_push($matches, ...array_values($list));
        }
        $matches[] = $grandFinal;

        return $matches;
    }
}
