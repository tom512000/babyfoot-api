<?php

namespace App\Ranking;

use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use App\Entity\Player;
use App\Entity\PlayerStats;
use App\Repository\GameMatchModeRepository;
use App\Repository\GameMatchRepository;
use App\Repository\PlayerStatsRepository;
use App\Repository\RankRepository;
use Doctrine\ORM\EntityManagerInterface;

final class StatsUpdater
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GameMatchRepository $matches,
        private readonly GameMatchModeRepository $modes,
        private readonly PlayerStatsRepository $stats,
        private readonly RankRepository $ranks,
        private readonly PointsCalculator $calculator,
    ) {
    }

    /**
     * Recalcule les statistiques d'un mode à partir de tout son historique.
     *
     * @param GameMatchMode $mode mode à recalculer
     * @param RankResolver|null $resolver rangs déjà chargés
     * @return void
     */
    public function recomputeMode(GameMatchMode $mode, ?RankResolver $resolver = null): void
    {
        $resolver ??= new RankResolver($this->ranks->findAllOrdered());

        /** @var array<string, Player> $players */
        $players = [];
        $history = array_map(static function (GameMatch $match) use (&$players): array {
            $ids = static function (iterable $team) use (&$players): array {
                $list = [];
                foreach ($team as $player) {
                    $id = (string) $player->getId();
                    $players[$id] = $player;
                    $list[] = $id;
                }

                return $list;
            };

            return ['winners' => $ids($match->getWinners()), 'losers' => $ids($match->getLosers())];
        }, $this->matches->findChronologicalForMode($mode));

        $standings = $this->calculator->compute($history, (int) $mode->getWinPoints(), (int) $mode->getLosePoints());

        $existing = [];
        foreach ($this->stats->findBy(['mode' => $mode]) as $stat) {
            $existing[(string) $stat->getPlayer()->getId()] = $stat;
        }

        foreach ($standings as $playerId => $standing) {
            $stat = $existing[$playerId] ?? null;
            if (null === $stat) {
                $stat = new PlayerStats($players[$playerId], $mode);
                $this->em->persist($stat);
            }
            unset($existing[$playerId]);

            $stat->update(
                $standing->points,
                $standing->minPoints,
                $standing->maxPoints,
                $standing->wins,
                $standing->losses,
                $resolver->resolve($standing->points),
            );
        }

        foreach ($existing as $stale) {
            $this->em->remove($stale);
        }

        $this->em->flush();
    }

    /**
     * Recalcule les statistiques de tous les modes.
     *
     * @return void
     */
    public function recomputeAll(): void
    {
        $resolver = new RankResolver($this->ranks->findAllOrdered());
        foreach ($this->modes->findAll() as $mode) {
            $this->recomputeMode($mode, $resolver);
        }
    }

    /**
     * Réattribue les rangs sans recalculer les points.
     *
     * @return void
     */
    public function reassignRanks(): void
    {
        $resolver = new RankResolver($this->ranks->findAllOrdered());
        foreach ($this->stats->findAll() as $stat) {
            $stat->setRank($resolver->resolve($stat->getCurrentPoints()));
        }

        $this->em->flush();
    }
}
