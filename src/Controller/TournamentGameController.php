<?php

namespace App\Controller;

use App\Entity\TournamentMatch;
use App\Tournament\TournamentBoard;
use App\Tournament\TournamentGames;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[IsGranted('ROLE_MEMBER')]
final readonly class TournamentGameController
{
    public function __construct(private TournamentGames $games, private TournamentBoard $board)
    {
    }

    /**
     * Enregistre une manche et renvoie le tableau à jour.
     *
     * @param TournamentMatch|null $data rencontre chargée par API Platform
     * @param Request $request requête (corps JSON)
     * @return JsonResponse
     */
    public function __invoke(?TournamentMatch $data, Request $request): JsonResponse
    {
        if (null === $data) {
            throw new NotFoundHttpException('Rencontre introuvable.');
        }

        $this->games->record($data, $request->toArray());

        return new JsonResponse($this->board->describe($data->getTournament()), JsonResponse::HTTP_CREATED);
    }
}
