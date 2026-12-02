<?php

namespace App\Controller;

use App\Entity\TournamentMatch;
use App\Tournament\TournamentBoard;
use App\Tournament\TournamentGames;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[IsGranted('ROLE_ADMIN')]
final readonly class TournamentMatchResetController
{
    public function __construct(private TournamentGames $games, private TournamentBoard $board)
    {
    }

    /**
     * Annule une rencontre et renvoie le tableau à jour.
     *
     * @param TournamentMatch|null $data rencontre chargée par API Platform
     * @return JsonResponse
     */
    public function __invoke(?TournamentMatch $data): JsonResponse
    {
        if (null === $data) {
            throw new NotFoundHttpException('Rencontre introuvable.');
        }

        $this->games->reset($data);

        return new JsonResponse($this->board->describe($data->getTournament()));
    }
}
