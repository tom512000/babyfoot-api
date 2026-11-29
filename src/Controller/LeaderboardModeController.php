<?php

namespace App\Controller;

use App\Entity\File;
use App\Entity\GameMatchMode;
use App\Entity\PlayerStats;
use App\Repository\PlayerStatsRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class LeaderboardModeController
{
    public function __construct(private PlayerStatsRepository $stats)
    {
    }

    /**
     * Classement d'un mode.
     *
     * @param GameMatchMode $data mode chargé par API Platform
     * @return JsonResponse
     */
    public function __invoke(GameMatchMode $data): JsonResponse
    {
        $rows = [];
        foreach ($this->stats->findLeaderboard($data) as $index => $stat) {
            $rows[] = $this->row($index + 1, $stat);
        }

        return new JsonResponse($rows);
    }

    /**
     * Ligne du classement.
     *
     * @param int $position rang dans le classement
     * @param PlayerStats $stat statistiques du joueur
     * @return array<string, mixed>
     */
    private function row(int $position, PlayerStats $stat): array
    {
        $player = $stat->getPlayer();
        $rank = $stat->getRank();

        return [
            'position' => $position,
            'player' => [
                'id' => (string) $player->getId(),
                'firstName' => $player->getFirstName(),
                'lastName' => $player->getLastName(),
                'nickname' => $player->getNickname(),
                'avatar' => $this->image($player->getAvatar()),
            ],
            'points' => [
                'currentPoints' => $stat->getCurrentPoints(),
                'minPoints' => $stat->getMinPoints(),
                'maxPoints' => $stat->getMaxPoints(),
            ],
            'wins' => $stat->getWins(),
            'losses' => $stat->getLosses(),
            'matches' => $stat->getMatches(),
            'rank' => null === $rank ? null : [
                'id' => (string) $rank->getId(),
                'name' => $rank->getName(),
                'image' => $this->image($rank->getImage()),
            ],
        ];
    }

    /**
     * Représentation courte d'une image.
     *
     * @param File|null $file image
     * @return array{id: string, filePath: string|null}|null
     */
    private function image(?File $file): ?array
    {
        return null === $file ? null : ['id' => (string) $file->getId(), 'filePath' => $file->getFilePath()];
    }
}
