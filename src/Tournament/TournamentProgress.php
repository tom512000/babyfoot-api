<?php

namespace App\Tournament;

use App\Entity\GameMatch;
use App\Entity\Tournament;
use App\Entity\TournamentMatch;
use App\Entity\TournamentTeam;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class TournamentProgress
{
    public function __construct(private readonly StandingsCalculator $standings)
    {
    }

    /**
     * Vérifie qu'une manche oppose bien les deux équipes de la rencontre, dans le bon mode.
     *
     * @param TournamentMatch $match rencontre
     * @param GameMatch $game manche
     * @return void
     */
    public function assertGameFits(TournamentMatch $match, GameMatch $game): void
    {
        if ($game->getMode() !== $match->getTournament()->getMode()) {
            throw new UnprocessableEntityHttpException('Une manche de tournoi se joue dans le mode du tournoi.');
        }

        $teamA = $match->getTeamA();
        $teamB = $match->getTeamB();
        $fits = null !== $teamA && null !== $teamB && (
            ($teamA->isMadeOf($game->getWinners()) && $teamB->isMadeOf($game->getLosers()))
            || ($teamB->isMadeOf($game->getWinners()) && $teamA->isMadeOf($game->getLosers()))
        );
        if (!$fits) {
            throw new UnprocessableEntityHttpException('Une manche de tournoi oppose les deux équipes de la rencontre.');
        }
    }

    /**
     * Vérifie qu'une nouvelle manche peut être jouée dans la rencontre.
     *
     * @param TournamentMatch $match rencontre
     * @return void
     */
    public function assertPlayable(TournamentMatch $match): void
    {
        if (!$match->isReady() || $match->isBye()) {
            throw new ConflictHttpException('Les deux équipes de cette rencontre ne sont pas encore connues.');
        }
        if (null !== $match->getWinner()) {
            throw new ConflictHttpException('Cette rencontre est déjà terminée.');
        }
    }

    /**
     * Recalcule le vainqueur d'une rencontre d'après ses manches et met à jour la suite du tournoi.
     *
     * @param TournamentMatch $match rencontre
     * @return void
     */
    public function refresh(TournamentMatch $match): void
    {
        $needed = $match->getTournament()->winsNeeded();
        $winner = match (true) {
            $match->winsOf($match->getTeamA()) >= $needed => $match->getTeamA(),
            $match->winsOf($match->getTeamB()) >= $needed => $match->getTeamB(),
            default => null,
        };

        if ($winner !== $match->getWinner()) {
            if (null !== $match->getWinner()) {
                $this->assertFollowingUnplayed($match);
            }
            $match->setWinner($winner);
            $this->propagate($match);
        }

        $this->qualifyGroupOf($match);
        $this->conclude($match->getTournament());
    }

    /**
     * Place un entrant dans un emplacement du tableau ; un exempt avance d'office.
     *
     * @param TournamentMatch $match rencontre
     * @param string $slot emplacement a ou b
     * @param TournamentTeam|null $team équipe, null pour libérer l'emplacement
     * @return void
     */
    public function placeEntry(TournamentMatch $match, string $slot, ?TournamentTeam $team): void
    {
        if (!$match->isBye()) {
            $match->place($slot, $team);

            return;
        }

        if ($team !== $match->getWinner()) {
            $this->assertFollowingUnplayed($match);
        }
        $match->markBye($team);
        $this->propagate($match);
    }

    /**
     * Annule une rencontre : ses manches sont à supprimer par l'appelant.
     *
     * @param TournamentMatch $match rencontre
     * @return list<GameMatch> manches retirées
     */
    public function reset(TournamentMatch $match): array
    {
        if ($match->isBye()) {
            throw new ConflictHttpException('Une équipe exemptée ne se rejoue pas.');
        }
        $this->assertFollowingUnplayed($match);

        $games = $match->getGames()->toArray();
        foreach ($games as $game) {
            $match->removeGame($game);
        }
        $match->setWinner(null);
        $this->propagate($match);
        $this->qualifyGroupOf($match);
        $this->conclude($match->getTournament());

        return $games;
    }

    /**
     * Place les qualifiés d'une poule terminée dans la phase finale, ou libère leurs places sinon.
     *
     * @param TournamentMatch $match rencontre de poule
     * @return void
     */
    private function qualifyGroupOf(TournamentMatch $match): void
    {
        $group = $match->getGroupNumber();
        if (MatchStage::Group !== $match->getStage() || null === $group) {
            return;
        }

        $tournament = $match->getTournament();
        $groupMatches = [];
        $knockout = [];
        foreach ($tournament->getMatches() as $candidate) {
            if (MatchStage::Group === $candidate->getStage() && $group === $candidate->getGroupNumber()) {
                $groupMatches[] = $candidate;
            } elseif (MatchStage::Main === $candidate->getStage() && 1 === $candidate->getRound()) {
                $knockout[] = $candidate;
            }
        }

        $complete = [] === array_filter($groupMatches, static fn (TournamentMatch $item): bool => null === $item->getWinner());
        $ranking = [];
        if ($complete) {
            $teams = array_values(array_filter($tournament->getTeams()->toArray(), static fn (TournamentTeam $team): bool => $group === $team->getGroupNumber()));
            $ranking = array_column($this->standings->compute($teams, $groupMatches), 'team');
        }

        foreach ($knockout as $entry) {
            foreach (['a', 'b'] as $slot) {
                $source = $entry->getSource($slot);
                if (null === $source || !str_starts_with($source, $group.'-')) {
                    continue;
                }
                $team = $ranking[(int) substr($source, \strlen($group.'-')) - 1] ?? null;
                if ($team === $entry->teamIn($slot)) {
                    continue;
                }
                if (!$entry->getGames()->isEmpty()) {
                    throw new ConflictHttpException('La phase finale a déjà commencé pour cette poule : annulez d\'abord la rencontre concernée.');
                }
                $this->placeEntry($entry, $slot, $team);
            }
        }
    }

    /**
     * Place le vainqueur et le perdant dans les rencontres suivantes.
     *
     * @param TournamentMatch $match rencontre
     * @return void
     */
    public function propagate(TournamentMatch $match): void
    {
        $next = $match->getNextMatch();
        if (null !== $next) {
            $this->placeEntry($next, (string) $match->getNextSlot(), $match->getWinner());
        }
        $loserNext = $match->getLoserNextMatch();
        if (null !== $loserNext) {
            $this->placeEntry($loserNext, (string) $match->getLoserNextSlot(), $match->getLoser());
        }
    }

    /**
     * Termine le tournoi quand toutes ses rencontres sont jouées, ou le rouvre.
     *
     * @param Tournament $tournament tournoi
     * @return void
     */
    public function conclude(Tournament $tournament): void
    {
        if ($tournament->isDraft()) {
            return;
        }

        foreach ($tournament->getMatches() as $match) {
            if (null === $match->getWinner()) {
                $tournament->conclude(null);

                return;
            }
        }

        $tournament->conclude($this->champion($tournament));
    }

    /**
     * Vainqueur d'un tournoi dont toutes les rencontres sont jouées.
     *
     * @param Tournament $tournament tournoi
     * @return TournamentTeam|null
     */
    private function champion(Tournament $tournament): ?TournamentTeam
    {
        if (TournamentFormat::RoundRobin === $tournament->getFormat()) {
            $matches = array_values($tournament->getMatches()->toArray());
            $rows = $this->standings->compute(array_values($tournament->getTeams()->toArray()), $matches);

            return $rows[0]['team'] ?? null;
        }

        $final = null;
        foreach ($tournament->getMatches() as $match) {
            if (MatchStage::GrandFinal === $match->getStage()) {
                return $match->getWinner();
            }
            if (MatchStage::Main === $match->getStage() && null === $match->getNextMatch()) {
                $final = $match;
            }
        }

        return $final?->getWinner();
    }

    /**
     * Refuse un changement de vainqueur si la suite a déjà été jouée.
     *
     * @param TournamentMatch $match rencontre
     * @return void
     */
    private function assertFollowingUnplayed(TournamentMatch $match): void
    {
        foreach ([$match->getNextMatch(), $match->getLoserNextMatch()] as $following) {
            if (null !== $following && !$following->getGames()->isEmpty()) {
                throw new ConflictHttpException('La rencontre suivante a déjà été jouée : annulez-la avant de changer ce résultat.');
            }
        }
    }
}
