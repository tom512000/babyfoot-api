<?php

namespace App\Controller;

use App\Entity\Tournament;
use App\Tournament\TournamentBoard;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class TournamentBracketController
{
    public function __construct(private TournamentBoard $board)
    {
    }

    /**
     * Tableau d'un tournoi.
     *
     * @param Tournament $data tournoi chargé par API Platform
     * @return JsonResponse
     */
    public function __invoke(Tournament $data): JsonResponse
    {
        return new JsonResponse($this->board->describe($data));
    }
}
