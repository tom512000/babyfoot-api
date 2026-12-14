<?php

namespace App\Tournament;

use App\Entity\Tournament;
use App\Entity\TournamentTeam;
use App\Repository\PlayerStatsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Random\Randomizer;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class TournamentStarter
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PlayerStatsRepository $stats,
        private readonly BracketGenerator $bracket,
        private readonly RoundRobinGenerator $roundRobin,
        private readonly GroupStageGenerator $groups,
        private readonly DoubleEliminationGenerator $doubleElimination,
        private readonly TournamentProgress $progress,
        private readonly Randomizer $randomizer = new Randomizer(),
    ) {
    }

    /**
     * Lance un tournoi en brouillon : équipes, têtes de série et rencontres.
     *
     * @param Tournament $tournament tournoi
     * @return void
     */
    public function start(Tournament $tournament): void
    {
        if (!$tournament->isDraft()) {
            throw new ConflictHttpException('Ce tournoi a déjà été lancé.');
        }
        $format = $tournament->getFormat();
        if (null === $format || !$format->isAvailable()) {
            throw new ConflictHttpException('Ce format n\'est pas encore disponible.');
        }

        if (TeamFormation::Random === $tournament->getTeamFormation() && !self::teamsCoverParticipants($tournament)) {
            $this->formTeams($tournament);
        }

        $teams = array_values($tournament->getTeams()->toArray());
        if (\count($teams) < 2) {
            throw new ConflictHttpException('Il faut au moins 2 équipes pour lancer le tournoi.');
        }
        $size = (int) $tournament->getMode()?->getTeamPlayerNumber();
        foreach ($teams as $team) {
            if ($team->getPlayers()->count() !== $size) {
                throw new ConflictHttpException(\sprintf('L\'équipe « %s » doit compter %d joueur(s).', $team->getName(), $size));
            }
        }

        $teams = TeamFormation::Seeded === $tournament->getTeamFormation()
            ? $this->bySeed($tournament, $teams)
            : $this->randomizer->shuffleArray($teams);
        foreach ($teams as $index => $team) {
            $team->setSeed($index + 1);
        }

        $this->em->wrapInTransaction(function () use ($tournament, $format, $teams): void {
            $matches = match ($format) {
                TournamentFormat::SingleElimination => $this->bracket->generate($tournament, $teams),
                TournamentFormat::GroupsKnockout => $this->groups->generate($tournament, $teams),
                TournamentFormat::DoubleElimination => $this->doubleElimination->generate($tournament, $teams),
                default => $this->roundRobin->generate($tournament, $teams),
            };
            foreach ($matches as $match) {
                $this->em->persist($match);
            }
            $tournament->start();
            $this->progress->conclude($tournament);
            $this->em->flush();
        });
    }

    /**
     * Tire les équipes au sort avant le lancement, pour les montrer et les retirer si besoin.
     *
     * @param Tournament $tournament tournoi en brouillon, en formation au hasard
     * @return void
     */
    public function drawTeams(Tournament $tournament): void
    {
        if (!$tournament->isDraft()) {
            throw new ConflictHttpException('Ce tournoi a déjà été lancé.');
        }
        if (TeamFormation::Random !== $tournament->getTeamFormation()) {
            throw new ConflictHttpException('Seule la formation « Équipes au hasard » tire les équipes au sort.');
        }

        $this->em->wrapInTransaction(function () use ($tournament): void {
            $this->formTeams($tournament);
            $this->em->flush();
        });
    }

    /**
     * Les équipes déjà tirées regroupent-elles exactement les participants ?
     *
     * @param Tournament $tournament tournoi
     * @return bool
     */
    private static function teamsCoverParticipants(Tournament $tournament): bool
    {
        $participants = [];
        foreach ($tournament->getParticipants() as $player) {
            $participants[(string) $player->getId()] = true;
        }
        $members = [];
        foreach ($tournament->getTeams() as $team) {
            foreach ($team->getPlayers() as $player) {
                $members[] = (string) $player->getId();
            }
        }
        sort($members);
        $expected = array_keys($participants);
        sort($expected);

        return [] !== $members && $members === $expected;
    }

    /**
     * Forme les équipes au hasard à partir des participants.
     *
     * @param Tournament $tournament tournoi
     * @return void
     */
    private function formTeams(Tournament $tournament): void
    {
        $size = max(1, (int) $tournament->getMode()?->getTeamPlayerNumber());
        $players = array_values($tournament->getParticipants()->toArray());
        if (\count($players) < 2 * $size) {
            throw new ConflictHttpException(\sprintf('Il faut au moins %d participants pour former 2 équipes.', 2 * $size));
        }
        if (0 !== \count($players) % $size) {
            throw new ConflictHttpException(\sprintf('Le nombre de participants doit être un multiple de %d.', $size));
        }

        foreach ($tournament->getTeams()->toArray() as $team) {
            $tournament->getTeams()->removeElement($team);
        }
        foreach (array_chunk($this->randomizer->shuffleArray($players), $size) as $members) {
            $team = new TournamentTeam();
            foreach ($members as $player) {
                $team->addPlayer($player);
            }
            $team->setName($team->defaultName());
            $tournament->addTeam($team);
            $this->em->persist($team);
        }
    }

    /**
     * Équipes de la plus forte à la plus faible : moyenne des points de leurs joueurs dans le mode.
     *
     * @param Tournament $tournament tournoi
     * @param list<TournamentTeam> $teams équipes
     * @return list<TournamentTeam>
     */
    private function bySeed(Tournament $tournament, array $teams): array
    {
        $points = [];
        foreach ($this->stats->findBy(['mode' => $tournament->getMode()]) as $stat) {
            $points[(string) $stat->getPlayer()->getId()] = $stat->getCurrentPoints();
        }

        $strength = static function (TournamentTeam $team) use ($points): float {
            $total = 0;
            foreach ($team->getPlayers() as $player) {
                $total += $points[(string) $player->getId()] ?? 0;
            }

            return $total / max(1, $team->getPlayers()->count());
        };

        usort($teams, static fn (TournamentTeam $left, TournamentTeam $right): int => $strength($right) <=> $strength($left) ?: strcmp($left->getName(), $right->getName()));

        return $teams;
    }
}
