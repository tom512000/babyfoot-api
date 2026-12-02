<?php

namespace App\Tournament;

use ApiPlatform\Validator\Exception\ValidationException;
use App\Entity\GameMatch;
use App\Entity\TournamentMatch;
use App\Ranking\StatsUpdater;
use App\Security\CurrentActor;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class TournamentGames
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly TournamentProgress $progress,
        private readonly StatsUpdater $stats,
        private readonly CurrentActor $actor,
    ) {
    }

    /**
     * Enregistre une manche d'une rencontre et fait avancer le tournoi.
     *
     * @param TournamentMatch $match rencontre
     * @param array<string, mixed> $payload winner (a|b), scoreWinners, scoreLosers, playedDate
     * @return GameMatch
     */
    public function record(TournamentMatch $match, array $payload): GameMatch
    {
        $this->progress->assertPlayable($match);

        $side = $payload['winner'] ?? null;
        if (!\in_array($side, ['a', 'b'], true)) {
            throw new UnprocessableEntityHttpException('Indiquez l\'équipe gagnante.');
        }
        [$winners, $losers] = 'a' === $side ? [$match->getTeamA(), $match->getTeamB()] : [$match->getTeamB(), $match->getTeamA()];

        $tournament = $match->getTournament();
        $game = (new GameMatch())
            ->setMode($tournament->getMode())
            ->setRegulation($tournament->getRegulation())
            ->setCreatedBy($this->actor->describe());
        foreach ($winners->getPlayers() as $player) {
            $game->addWinner($player);
        }
        foreach ($losers->getPlayers() as $player) {
            $game->addLoser($player);
        }
        if (\is_int($payload['scoreWinners'] ?? null)) {
            $game->setScoreWinners($payload['scoreWinners']);
        }
        if (\is_int($payload['scoreLosers'] ?? null)) {
            $game->setScoreLosers($payload['scoreLosers']);
        }
        if (\is_string($payload['playedDate'] ?? null)) {
            try {
                $game->setPlayedDate(new DateTime($payload['playedDate']));
            } catch (Exception) {
                throw new UnprocessableEntityHttpException('Date de match invalide.');
            }
        }

        $violations = $this->validator->validate($game);
        if (\count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $this->em->wrapInTransaction(function () use ($match, $game, $tournament): void {
            $this->em->persist($game);
            $match->addGame($game);
            $this->progress->refresh($match);
            $this->em->flush();
            if ($tournament->countsForRanking()) {
                $this->stats->recomputeMode($tournament->getMode());
            }
        });

        return $game;
    }

    /**
     * Annule une rencontre et supprime ses manches.
     *
     * @param TournamentMatch $match rencontre
     * @return void
     */
    public function reset(TournamentMatch $match): void
    {
        $tournament = $match->getTournament();
        $this->em->wrapInTransaction(function () use ($match, $tournament): void {
            foreach ($this->progress->reset($match) as $game) {
                $this->em->remove($game);
            }
            $this->em->flush();
            if ($tournament->countsForRanking()) {
                $this->stats->recomputeMode($tournament->getMode());
            }
        });
    }
}
