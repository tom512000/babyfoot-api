<?php

namespace App\Tournament;

use App\Entity\Tournament;
use App\Entity\TournamentMatch;
use App\Entity\TournamentTeam;
use Random\Randomizer;

final class BracketGenerator
{
    public function __construct(
        private readonly TournamentProgress $progress,
        private readonly Randomizer $randomizer = new Randomizer(),
    ) {
    }

    /**
     * Crée le tableau à élimination directe : exempts tirés au sort, petite finale en option.
     *
     * @param Tournament $tournament tournoi
     * @param list<TournamentTeam> $teams équipes de la plus forte à la plus faible
     * @return list<TournamentMatch>
     */
    public function generate(Tournament $tournament, array $teams): array
    {
        ['matches' => $matches, 'slots' => $slots] = $this->build($tournament, \count($teams));
        foreach ($slots as $index => [$match, $slot]) {
            $this->progress->placeEntry($match, $slot, $teams[$index]);
        }

        return $matches;
    }

    /**
     * Structure du tableau : rencontres reliées, exempts réservés et emplacements du premier tour par tête de série.
     *
     * @param Tournament $tournament tournoi
     * @param int $count nombre d'entrants
     * @param bool $thirdPlace petite finale si le tournoi la demande
     * @return array{matches: list<TournamentMatch>, slots: list<array{0: TournamentMatch, 1: string}>}
     */
    public function build(Tournament $tournament, int $count, bool $thirdPlace = true): array
    {
        $size = 2;
        while ($size < $count) {
            $size *= 2;
        }
        $rounds = (int) log($size, 2);

        /** @var array<int, list<TournamentMatch>> $grid */
        $grid = [];
        for ($round = 1; $round <= $rounds; ++$round) {
            $grid[$round] = [];
            for ($position = 0; $position < $size >> $round; ++$position) {
                $grid[$round][] = new TournamentMatch($tournament, MatchStage::Main, $round, $position);
            }
        }
        for ($round = 1; $round < $rounds; ++$round) {
            foreach ($grid[$round] as $position => $match) {
                $match->feedWinnerTo($grid[$round + 1][intdiv($position, 2)], 0 === $position % 2 ? 'a' : 'b');
            }
        }

        $seeds = self::seedOrder($size);
        $byeMatches = $size - $count > 0 ? (array) $this->randomizer->pickArrayKeys($grid[1], $size - $count) : [];

        $slots = [];
        foreach ($grid[1] as $position => $match) {
            [$seedA, $seedB] = [$seeds[2 * $position], $seeds[2 * $position + 1]];
            if (\in_array($position, $byeMatches, true)) {
                $match->markBye(null);
                $slots[] = ['match' => $match, 'slot' => 'a', 'seed' => min($seedA, $seedB)];
                continue;
            }
            $slots[] = ['match' => $match, 'slot' => 'a', 'seed' => $seedA];
            $slots[] = ['match' => $match, 'slot' => 'b', 'seed' => $seedB];
        }
        usort($slots, static fn (array $left, array $right): int => $left['seed'] <=> $right['seed']);

        $matches = array_merge(...array_values($grid));

        $semis = $grid[$rounds - 1] ?? [];
        $hasRealSemis = 2 === \count($semis) && [] === array_filter($semis, static fn (TournamentMatch $match): bool => $match->isBye());
        if ($thirdPlace && $tournament->hasThirdPlaceMatch() && $hasRealSemis) {
            $third = new TournamentMatch($tournament, MatchStage::ThirdPlace, $rounds, 0);
            $semis[0]->feedLoserTo($third, 'a');
            $semis[1]->feedLoserTo($third, 'b');
            $matches[] = $third;
        }

        return [
            'matches' => $matches,
            'slots' => array_map(static fn (array $slot): array => [$slot['match'], $slot['slot']], $slots),
        ];
    }

    /**
     * Ordre des têtes de série dans le premier tour : 1 et 2 ne se croisent qu'en finale.
     *
     * @param int $size taille du tableau (puissance de 2)
     * @return list<int>
     */
    public static function seedOrder(int $size): array
    {
        $order = [1, 2];
        while (\count($order) < $size) {
            $total = \count($order) * 2 + 1;
            $next = [];
            foreach ($order as $seed) {
                $next[] = $seed;
                $next[] = $total - $seed;
            }
            $order = $next;
        }

        return $order;
    }
}
