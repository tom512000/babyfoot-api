<?php

namespace App\Controller;

use App\Repository\GameMatchModeRepository;
use App\Repository\PlayerStatsRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
readonly class LeaderboardModeController
{
    public function __construct(
        private GameMatchModeRepository $modeRepo,
        private PlayerStatsRepository $statsRepo
    ) {}

    public function __invoke(string $id): JsonResponse
    {
        $mode = $this->modeRepo->find($id);
        if (!$mode) {
            return new JsonResponse(['error' => 'Mode not found'], 404);
        }

        $stats = $this->statsRepo->createQueryBuilder('ps')
            ->join('ps.player', 'p')
            ->where('ps.mode = :mode')
            ->setParameter('mode', $mode)
            ->orderBy('ps.currentPoints', 'DESC')
            ->getQuery()
            ->getResult();

        $data = array_map(function ($stat) {
            return [
                'player' => [
                    'id' => $stat->getPlayer()->getId(),
                    'firstName' => $stat->getPlayer()->getFirstName(),
                    'lastName' => $stat->getPlayer()->getLastName(),
                    'nickname' => $stat->getPlayer()->getNickname(),
                    'avatar' => $stat->getPlayer()->getAvatar() ? [
                        'id' => $stat->getPlayer()->getAvatar()->getId(),
                        'filePath' => $stat->getPlayer()->getAvatar()->getFilePath(),
                    ] : null,
                ],
                'points' => [
                    'currentPoints' => $stat->getCurrentPoints(),
                    'minPoints' => $stat->getMinPoints(),
                    'maxPoints' => $stat->getMaxPoints(),
                ],
                'rank' => [
                    'id' => $stat->getRank()->getId(),
                    'name' => $stat->getRank()->getName(),
                    'image' => $stat->getRank()->getImage() ? [
                        'id' => $stat->getRank()->getImage()->getId(),
                        'filePath' => $stat->getRank()->getImage()->getFilePath(),
                    ] : null,
                ],
            ];
        }, $stats);

        return new JsonResponse($data);
    }
}
