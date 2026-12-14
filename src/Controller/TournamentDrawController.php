<?php

namespace App\Controller;

use App\Entity\Tournament;
use App\Tournament\TournamentBoard;
use App\Tournament\TournamentStarter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[IsGranted('ROLE_ADMIN')]
final readonly class TournamentDrawController
{
    public function __construct(private TournamentStarter $starter, private TournamentBoard $board)
    {
    }

    /**
     * Tire les équipes au sort et renvoie le tableau.
     *
     * @param Tournament|null $data tournoi chargé par API Platform
     * @return JsonResponse
     */
    public function __invoke(?Tournament $data): JsonResponse
    {
        if (null === $data) {
            throw new NotFoundHttpException('Tournoi introuvable.');
        }

        $this->starter->drawTeams($data);

        return new JsonResponse($this->board->describe($data));
    }
}
