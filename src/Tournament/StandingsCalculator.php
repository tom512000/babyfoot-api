<?php

namespace App\Tournament;

use App\Entity\TournamentMatch;
use App\Entity\TournamentTeam;

final class StandingsCalculator
{
    /**
     * Classement : victoires, différence de buts, buts marqués, puis confrontation directe.
     *
     * @param list<TournamentTeam> $teams équipes classées
     * @param list<TournamentMatch> $matches rencontres entre ces équipes
     * @return list<array{team: TournamentTeam, played: int, wins: int, losses: int, goalsFor: int, goalsAgainst: int, goalDifference: int}>
     */
    public function compute(array $teams, array $matches): array
    {
        $rows = [];
        foreach ($teams as $team) {
            $rows[spl_object_id($team)] = ['team' => $team, 'played' => 0, 'wins' => 0, 'losses' => 0, 'goalsFor' => 0, 'goalsAgainst' => 0, 'goalDifference' => 0];
        }

        foreach ($matches as $match) {
            $teamA = $match->getTeamA();
            $teamB = $match->getTeamB();
            if (null === $teamA || null === $teamB || !isset($rows[spl_object_id($teamA)], $rows[spl_object_id($teamB)])) {
                continue;
            }

            foreach ($match->getGames() as $game) {
                $winnerIsA = $teamA->isMadeOf($game->getWinners());
                $scoreA = $winnerIsA ? (int) $game->getScoreWinners() : (int) $game->getScoreLosers();
                $scoreB = $winnerIsA ? (int) $game->getScoreLosers() : (int) $game->getScoreWinners();
                $rows[spl_object_id($teamA)]['goalsFor'] += $scoreA;
                $rows[spl_object_id($teamA)]['goalsAgainst'] += $scoreB;
                $rows[spl_object_id($teamB)]['goalsFor'] += $scoreB;
                $rows[spl_object_id($teamB)]['goalsAgainst'] += $scoreA;
            }

            $winner = $match->getWinner();
            if (null === $winner) {
                continue;
            }
            $loser = $match->opponentOf($winner);
            ++$rows[spl_object_id($winner)]['played'];
            ++$rows[spl_object_id($winner)]['wins'];
            ++$rows[spl_object_id($loser)]['played'];
            ++$rows[spl_object_id($loser)]['losses'];
        }

        foreach ($rows as &$row) {
            $row['goalDifference'] = $row['goalsFor'] - $row['goalsAgainst'];
        }
        unset($row);

        $rows = array_values($rows);
        usort($rows, static function (array $left, array $right) use ($matches): int {
            return [$right['wins'], $right['goalDifference'], $right['goalsFor']] <=> [$left['wins'], $left['goalDifference'], $left['goalsFor']]
                ?: self::headToHead($left['team'], $right['team'], $matches)
                ?: strcmp($left['team']->getName(), $right['team']->getName());
        });

        return $rows;
    }

    /**
     * Départage par la rencontre entre deux équipes.
     *
     * @param TournamentTeam $left première équipe
     * @param TournamentTeam $right seconde équipe
     * @param list<TournamentMatch> $matches rencontres
     * @return int négatif si la première passe devant
     */
    private static function headToHead(TournamentTeam $left, TournamentTeam $right, array $matches): int
    {
        foreach ($matches as $match) {
            $teams = [$match->getTeamA(), $match->getTeamB()];
            if (\in_array($left, $teams, true) && \in_array($right, $teams, true) && null !== $match->getWinner()) {
                return $match->getWinner() === $left ? -1 : 1;
            }
        }

        return 0;
    }
}
