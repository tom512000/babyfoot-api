<?php

namespace App\Tournament;

use App\Entity\File;
use App\Entity\Player;
use App\Entity\Tournament;
use App\Entity\TournamentMatch;
use App\Entity\TournamentTeam;

final class TournamentBoard
{
    public function __construct(private readonly StandingsCalculator $standings)
    {
    }

    /**
     * Tableau complet d'un tournoi.
     *
     * @param Tournament $tournament tournoi
     * @return array<string, mixed>
     */
    public function describe(Tournament $tournament): array
    {
        $matches = array_values($tournament->getMatches()->toArray());
        usort($matches, static fn (TournamentMatch $left, TournamentMatch $right): int => [$left->getStage()->value, $left->getRound(), $left->getPosition()] <=> [$right->getStage()->value, $right->getRound(), $right->getPosition()]);

        $league = array_values(array_filter($matches, static fn (TournamentMatch $match): bool => MatchStage::League === $match->getStage()));
        $standings = [] === $league ? [] : array_map(
            static fn (array $row): array => ['team' => (string) $row['team']->getId()] + array_diff_key($row, ['team' => true]),
            $this->standings->compute(array_values($tournament->getTeams()->toArray()), $league),
        );

        return [
            'id' => (string) $tournament->getId(),
            'status' => $tournament->getStatus()->value,
            'winner' => null === $tournament->getWinner() ? null : (string) $tournament->getWinner()->getId(),
            'teams' => array_map($this->team(...), array_values($tournament->getTeams()->toArray())),
            'participants' => array_map($this->player(...), array_values($tournament->getParticipants()->toArray())),
            'matches' => array_map($this->match(...), $matches),
            'standings' => $standings,
        ];
    }

    /**
     * @param TournamentTeam $team équipe
     * @return array<string, mixed>
     */
    private function team(TournamentTeam $team): array
    {
        return [
            'id' => (string) $team->getId(),
            'name' => $team->getName(),
            'seed' => $team->getSeed(),
            'players' => array_map($this->player(...), array_values($team->getPlayers()->toArray())),
        ];
    }

    /**
     * @param Player $player joueur
     * @return array<string, mixed>
     */
    private function player(Player $player): array
    {
        return [
            'id' => (string) $player->getId(),
            'nickname' => $player->getNickname(),
            'firstName' => $player->getFirstName(),
            'lastName' => $player->getLastName(),
            'archived' => $player->isArchived(),
            'avatar' => $this->image($player->getAvatar()),
        ];
    }

    /**
     * @param TournamentMatch $match rencontre
     * @return array<string, mixed>
     */
    private function match(TournamentMatch $match): array
    {
        $teamA = $match->getTeamA();
        $games = [];
        foreach ($match->getGames() as $game) {
            $games[] = [
                'id' => (string) $game->getId(),
                'winner' => null !== $teamA && $teamA->isMadeOf($game->getWinners()) ? 'a' : 'b',
                'scoreWinners' => $game->getScoreWinners(),
                'scoreLosers' => $game->getScoreLosers(),
                'playedDate' => $game->getPlayedDate()?->format(\DATE_ATOM),
            ];
        }

        return [
            'id' => (string) $match->getId(),
            'stage' => $match->getStage()->value,
            'round' => $match->getRound(),
            'position' => $match->getPosition(),
            'status' => $match->getStatus()->value,
            'teamA' => null === $teamA ? null : (string) $teamA->getId(),
            'teamB' => null === $match->getTeamB() ? null : (string) $match->getTeamB()->getId(),
            'winner' => null === $match->getWinner() ? null : (string) $match->getWinner()->getId(),
            'nextMatch' => null === $match->getNextMatch() ? null : (string) $match->getNextMatch()->getId(),
            'wins' => ['a' => $match->winsOf($teamA), 'b' => $match->winsOf($match->getTeamB())],
            'games' => $games,
        ];
    }

    /**
     * @param File|null $file image
     * @return array{id: string, filePath: string|null}|null
     */
    private function image(?File $file): ?array
    {
        return null === $file ? null : ['id' => (string) $file->getId(), 'filePath' => $file->getFilePath()];
    }
}
