<?php

namespace App\Tournament;

use App\Entity\Tournament;
use App\Entity\TournamentMatch;
use App\Entity\TournamentTeam;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class GroupStageGenerator
{
    public function __construct(
        private readonly RoundRobinGenerator $roundRobin,
        private readonly BracketGenerator $bracket,
    ) {
    }

    /**
     * Crée les poules en serpentin, leurs rencontres, et la phase finale aux places réservées.
     *
     * @param Tournament $tournament tournoi
     * @param list<TournamentTeam> $teams équipes de la plus forte à la plus faible
     * @return list<TournamentMatch>
     */
    public function generate(Tournament $tournament, array $teams): array
    {
        $groupCount = (int) $tournament->getGroupCount();
        $qualifiers = (int) $tournament->getQualifiersPerGroup();
        if (\count($teams) < 2 * $groupCount) {
            throw new ConflictHttpException(\sprintf('Il faut au moins %d équipes pour former %d poules.', 2 * $groupCount, $groupCount));
        }

        /** @var array<int, list<TournamentTeam>> $groups */
        $groups = array_fill(1, $groupCount, []);
        foreach ($teams as $index => $team) {
            $pass = intdiv($index, $groupCount);
            $offset = $index % $groupCount;
            $number = 0 === $pass % 2 ? $offset + 1 : $groupCount - $offset;
            $groups[$number][] = $team;
            $team->setGroupNumber($number);
        }

        $smallest = min(array_map('count', $groups));
        if ($qualifiers > $smallest) {
            throw new ConflictHttpException(\sprintf('Une poule de %d équipes ne peut pas qualifier %d équipes.', $smallest, $qualifiers));
        }

        $matches = [];
        foreach ($groups as $number => $members) {
            foreach ($this->roundRobin->generate($tournament, $members, MatchStage::Group) as $match) {
                $match->setGroupNumber($number);
                $matches[] = $match;
            }
        }

        $entries = [];
        for ($rank = 1; $rank <= $qualifiers; ++$rank) {
            for ($number = 1; $number <= $groupCount; ++$number) {
                $entries[] = $number.'-'.$rank;
            }
        }
        ['matches' => $knockout, 'slots' => $slots] = $this->bracket->build($tournament, \count($entries));
        foreach ($slots as $index => [$match, $slot]) {
            $match->setSource($slot, $entries[$index]);
        }

        return array_merge($matches, $knockout);
    }
}
