<?php

namespace App\Tests\Functional;

use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use App\Entity\Player;

final class TournamentTest extends ApiTestCase
{
    private GameMatchMode $solo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultRanks();
        $this->solo = $this->createMode('1v1', 1, 10, -5);
    }

    /**
     * @param array<string, mixed> $fields champs à surcharger
     * @return array<string, mixed>
     */
    private function createTournament(array $fields = [], ?GameMatchMode $mode = null): array
    {
        [$status, $body] = $this->request('POST', '/api/tournaments', $fields + [
            'name' => 'Coupe d\'hiver',
            'mode' => $this->iri($mode ?? $this->solo),
            'format' => 'single_elimination',
        ], $this->adminToken());
        self::assertSame(201, $status, json_encode($body));

        return $body;
    }

    /**
     * @param array<string, mixed> $tournament tournoi
     * @param list<Player> $players joueurs
     * @return array{0: int, 1: mixed}
     */
    private function addTeam(array $tournament, array $players): array
    {
        return $this->request('POST', '/api/tournament_teams', [
            'tournament' => $tournament['@id'],
            'players' => array_map($this->iri(...), $players),
        ], $this->adminToken());
    }

    /**
     * @param array<string, mixed> $tournament tournoi
     * @return list<Player>
     */
    private function addSoloTeams(array $tournament, int $count): array
    {
        $players = [];
        for ($index = 1; $index <= $count; ++$index) {
            $player = $this->createPlayer('joueur'.$index);
            [$status, $body] = $this->addTeam($tournament, [$player]);
            self::assertSame(201, $status, json_encode($body));
            $players[] = $player;
        }

        return $players;
    }

    /**
     * @param array<string, mixed> $tournament tournoi
     * @return array{0: int, 1: mixed}
     */
    private function start(array $tournament): array
    {
        return $this->request('POST', '/api/tournaments/'.$tournament['id'].'/start', null, $this->adminToken());
    }

    /**
     * @param array<string, mixed> $tournament tournoi
     * @return array<string, mixed>
     */
    private function bracket(array $tournament): array
    {
        [$status, $body] = $this->request('GET', '/api/tournaments/'.$tournament['id'].'/bracket');
        self::assertSame(200, $status);

        return $body;
    }

    /**
     * @param array<string, mixed> $bracket tableau
     * @return list<array<string, mixed>>
     */
    private static function stageMatches(array $bracket, string $stage, ?int $round = null): array
    {
        $matches = array_values(array_filter(
            $bracket['matches'],
            static fn (array $match): bool => $match['stage'] === $stage && (null === $round || $match['round'] === $round),
        ));
        usort($matches, static fn (array $left, array $right): int => [$left['round'], $left['position']] <=> [$right['round'], $right['position']]);

        return $matches;
    }

    /**
     * @param array<string, mixed> $match rencontre
     * @return array{0: int, 1: mixed}
     */
    private function play(array $match, string $winner = 'a', int $scoreWinners = 10, int $scoreLosers = 5, ?string $token = null): array
    {
        return $this->request('POST', '/api/tournament_matches/'.$match['id'].'/games', [
            'winner' => $winner,
            'scoreWinners' => $scoreWinners,
            'scoreLosers' => $scoreLosers,
        ], $token ?? $this->memberToken(), 'application/json');
    }

    public function testOnlyAnAdminCreatesATournamentAndEveryoneReadsIt(): void
    {
        [$member] = $this->request('POST', '/api/tournaments', ['name' => 'X', 'mode' => $this->iri($this->solo), 'format' => 'round_robin'], $this->memberToken());
        $tournament = $this->createTournament();
        [$list, $listBody] = $this->request('GET', '/api/tournaments');

        self::assertSame(403, $member);
        self::assertSame('draft', $tournament['status']);
        self::assertTrue($tournament['countsForRanking']);
        self::assertSame(1, $tournament['bestOf']);
        self::assertSame('seeded', $tournament['teamFormation']);
        self::assertSame('1v1', $tournament['mode']['name']);
        self::assertSame(200, $list);
        self::assertSame(1, $listBody['totalItems']);
    }

    /**
     * Joue toutes les rencontres prêtes jusqu'à la fin du tournoi.
     *
     * @param array<string, mixed> $tournament tournoi
     * @param callable(array<string, mixed>): string $winner côté gagnant de chaque rencontre
     * @return int nombre de rencontres jouées
     */
    private function playAll(array $tournament, callable $winner): int
    {
        $played = 0;
        while (true) {
            $ready = array_values(array_filter($this->bracket($tournament)['matches'], static fn (array $match): bool => 'ready' === $match['status']));
            if ([] === $ready) {
                return $played;
            }
            [$status] = $this->play($ready[0], $winner($ready[0]));
            self::assertSame(201, $status);
            ++$played;
        }
    }

    public function testDoubleEliminationNeedsThreeTeams(): void
    {
        $tournament = $this->createTournament(['format' => 'double_elimination']);
        $this->addSoloTeams($tournament, 2);

        [$status, $body] = $this->start($tournament);

        self::assertSame(409, $status);
        self::assertSame('La double élimination demande au moins 3 équipes.', self::errorOf($body));
    }

    public function testDoubleEliminationSendsLosersToTheLosersBracket(): void
    {
        $tournament = $this->createTournament(['format' => 'double_elimination', 'thirdPlaceMatch' => true]);
        $this->addSoloTeams($tournament, 4);
        [, $bracket] = $this->start($tournament);

        self::assertCount(3, self::stageMatches($bracket, 'main'));
        self::assertCount(2, self::stageMatches($bracket, 'losers'));
        self::assertCount(1, self::stageMatches($bracket, 'grand_final'));
        self::assertCount(0, self::stageMatches($bracket, 'third_place'));

        [$semi, $otherSemi] = self::stageMatches($bracket, 'main', 1);
        $this->play($semi);
        $this->play($otherSemi);
        $losersFirst = self::stageMatches($this->bracket($tournament), 'losers', 1)[0];
        self::assertSame([$semi['teamB'], $otherSemi['teamB']], [$losersFirst['teamA'], $losersFirst['teamB']]);

        $final = self::stageMatches($this->bracket($tournament), 'main', 2)[0];
        $this->play($final);
        $losersFinal = self::stageMatches($this->bracket($tournament), 'losers', 2)[0];
        self::assertSame($final['teamB'], $losersFinal['teamB']);

        self::assertSame(3, $this->playAll($tournament, static fn (): string => 'a'));
        $bracket = $this->bracket($tournament);
        self::assertSame('finished', $bracket['status']);
        self::assertSame($final['teamA'], $bracket['winner']);
    }

    public function testLosersBracketWinnerCanTakeTheTitle(): void
    {
        $tournament = $this->createTournament(['format' => 'double_elimination']);
        $this->addSoloTeams($tournament, 4);
        $this->start($tournament);

        $this->playAll($tournament, static fn (array $match): string => 'grand_final' === $match['stage'] ? 'b' : 'a');
        $bracket = $this->bracket($tournament);
        $grandFinal = self::stageMatches($bracket, 'grand_final')[0];

        self::assertSame('finished', $bracket['status']);
        self::assertSame($grandFinal['teamB'], $bracket['winner']);
    }

    public function testDoubleEliminationWithByesNeedsTwoLossesPerEliminatedTeam(): void
    {
        foreach ([3, 5, 6, 7] as $count) {
            $tournament = $this->createTournament(['name' => 'Double '.$count, 'format' => 'double_elimination']);
            for ($index = 1; $index <= $count; ++$index) {
                $this->addTeam($tournament, [$this->createPlayer('d'.$count.'-'.$index)]);
            }
            [$status] = $this->start($tournament);
            self::assertSame(200, $status);

            $played = $this->playAll($tournament, static fn (): string => 'a');
            $bracket = $this->bracket($tournament);

            self::assertSame('finished', $bracket['status'], $count.' équipes');
            self::assertSame(2 * $count - 2, $played, $count.' équipes');
        }
    }

    public function testWinnersBracketResultCannotChangeOnceItsLoserPlayed(): void
    {
        $tournament = $this->createTournament(['format' => 'double_elimination']);
        $this->addSoloTeams($tournament, 4);
        [, $bracket] = $this->start($tournament);
        [$semi, $otherSemi] = self::stageMatches($bracket, 'main', 1);
        $this->play($semi);
        $this->play($otherSemi);
        $this->play(self::stageMatches($this->bracket($tournament), 'losers', 1)[0]);

        [$status, $body] = $this->request('POST', '/api/tournament_matches/'.$semi['id'].'/reset', null, $this->adminToken());

        self::assertSame(409, $status);
        self::assertStringContainsString('annulez-la', self::errorOf($body));
    }

    public function testTeamsMustMatchTheModeAndNotShareAPlayer(): void
    {
        $duo = $this->createMode('2v2', 2);
        $tournament = $this->createTournament([], $duo);
        [$alice, $bob, $carol] = [$this->createPlayer('alice'), $this->createPlayer('bob'), $this->createPlayer('carol')];

        [$short, $shortBody] = $this->addTeam($tournament, [$alice]);
        [$created, $team] = $this->addTeam($tournament, [$alice, $bob]);
        [$shared, $sharedBody] = $this->addTeam($tournament, [$alice, $carol]);

        self::assertSame(422, $short);
        self::assertStringContainsString('2 joueur(s)', self::errorOf($shortBody));
        self::assertSame(201, $created);
        self::assertSame('alice & bob', $team['name']);
        self::assertSame(422, $shared);
        self::assertStringContainsString('joue déjà', self::errorOf($sharedBody));
    }

    public function testSingleEliminationDrawsByesAndAdvancesThem(): void
    {
        $tournament = $this->createTournament();
        $this->addSoloTeams($tournament, 6);

        [$status, $bracket] = $this->start($tournament);
        $first = self::stageMatches($bracket, 'main', 1);
        $byes = array_values(array_filter($first, static fn (array $match): bool => 'bye' === $match['status']));
        $second = self::stageMatches($bracket, 'main', 2);

        self::assertSame(200, $status);
        self::assertSame('in_progress', $bracket['status']);
        self::assertCount(7, self::stageMatches($bracket, 'main'));
        self::assertCount(2, $byes);
        foreach ($byes as $bye) {
            self::assertSame($bye['teamA'], $bye['winner']);
            $next = array_values(array_filter($second, static fn (array $match): bool => $match['id'] === $bye['nextMatch']))[0];
            self::assertContains($bye['winner'], [$next['teamA'], $next['teamB']]);
        }
        self::assertSame([1, 2, 3, 4, 5, 6], array_map(static fn (array $team): int => $team['seed'], $bracket['teams']));
    }

    public function testPlayingTheBracketCrownsTheWinnerAndFillsTheThirdPlace(): void
    {
        $tournament = $this->createTournament(['thirdPlaceMatch' => true]);
        $this->addSoloTeams($tournament, 4);
        [, $bracket] = $this->start($tournament);

        foreach (self::stageMatches($bracket, 'main', 1) as $semi) {
            [$status] = $this->play($semi);
            self::assertSame(201, $status);
        }
        $bracket = $this->bracket($tournament);
        $final = self::stageMatches($bracket, 'main', 2)[0];
        $third = self::stageMatches($bracket, 'third_place')[0];
        self::assertSame('ready', $final['status']);
        self::assertSame('ready', $third['status']);

        $this->play($third, 'b');
        [, $bracket] = $this->play($final, 'b');

        self::assertSame('finished', $bracket['status']);
        self::assertSame($final['teamB'], $bracket['winner']);
    }

    public function testBestOfThreeNeedsTwoGamesAndThenCloses(): void
    {
        $tournament = $this->createTournament(['bestOf' => 3]);
        $this->addSoloTeams($tournament, 2);
        [, $bracket] = $this->start($tournament);
        $final = self::stageMatches($bracket, 'main', 1)[0];

        [, $afterOne] = $this->play($final, 'a');
        $this->play($final, 'b');
        [, $afterThree] = $this->play($final, 'a');
        [$extra, $extraBody] = $this->play($final, 'a');

        self::assertNull(self::stageMatches($afterOne, 'main')[0]['winner']);
        self::assertSame(['a' => 2, 'b' => 1], self::stageMatches($afterThree, 'main')[0]['wins']);
        self::assertSame($final['teamA'], $afterThree['winner']);
        self::assertSame(409, $extra);
        self::assertSame('Cette rencontre est déjà terminée.', self::errorOf($extraBody));
    }

    public function testResultCannotChangeOnceTheNextRoundIsPlayedUntilItIsReset(): void
    {
        $tournament = $this->createTournament();
        $this->addSoloTeams($tournament, 4);
        [, $bracket] = $this->start($tournament);
        [$semi, $otherSemi] = self::stageMatches($bracket, 'main', 1);
        $this->play($semi);
        $this->play($otherSemi);
        $final = self::stageMatches($this->bracket($tournament), 'main', 2)[0];
        $this->play($final);

        $game = $this->em()->getRepository(GameMatch::class)->findOneBy(['tournamentMatch' => $semi['id']]);
        $winners = array_map($this->iri(...), $game->getLosers()->toArray());
        $losers = array_map($this->iri(...), $game->getWinners()->toArray());
        [$swap, $swapBody] = $this->request('PATCH', '/api/game_matches/'.$game->getId(), ['winners' => $winners, 'losers' => $losers], $this->adminToken());
        [$resetSemi] = $this->request('POST', '/api/tournament_matches/'.$semi['id'].'/reset', null, $this->adminToken());
        [$resetFinal] = $this->request('POST', '/api/tournament_matches/'.$final['id'].'/reset', null, $this->adminToken());
        [$resetAgain, $bracket] = $this->request('POST', '/api/tournament_matches/'.$semi['id'].'/reset', null, $this->adminToken());

        self::assertSame(409, $swap);
        self::assertStringContainsString('annulez-la', self::errorOf($swapBody));
        self::assertSame(409, $resetSemi);
        self::assertSame(200, $resetFinal);
        self::assertSame(200, $resetAgain);
        self::assertNull(self::stageMatches($bracket, 'main', 1)[0]['winner']);
        self::assertNull(self::stageMatches($bracket, 'main', 2)[0]['teamA']);
        self::assertSame('in_progress', $bracket['status']);
    }

    public function testMemberCannotResetAndAnonymousCannotPlay(): void
    {
        $tournament = $this->createTournament();
        $this->addSoloTeams($tournament, 2);
        [$memberStart] = $this->request('POST', '/api/tournaments/'.$tournament['id'].'/start', null, $this->memberToken());
        [$anonymousStart] = $this->request('POST', '/api/tournaments/'.$tournament['id'].'/start');
        [, $bracket] = $this->start($tournament);
        $final = self::stageMatches($bracket, 'main', 1)[0];

        self::assertSame(403, $memberStart);
        self::assertSame(401, $anonymousStart);

        [$anonymous] = $this->request('POST', '/api/tournament_matches/'.$final['id'].'/games', ['winner' => 'a', 'scoreWinners' => 10, 'scoreLosers' => 2], null, 'application/json');
        [$noWinner, $noWinnerBody] = $this->play($final, 'x');
        [$badScore] = $this->play($final, 'a', 3, 5);
        [$reset] = $this->request('POST', '/api/tournament_matches/'.$final['id'].'/reset', null, $this->memberToken());

        self::assertSame(401, $anonymous);
        self::assertSame(422, $noWinner);
        self::assertSame('Indiquez l\'équipe gagnante.', self::errorOf($noWinnerBody));
        self::assertSame(422, $badScore);
        self::assertSame(403, $reset);
    }

    public function testMatchWithUnknownTeamsCannotBePlayed(): void
    {
        $tournament = $this->createTournament();
        $this->addSoloTeams($tournament, 4);
        [, $bracket] = $this->start($tournament);

        [$status, $body] = $this->play(self::stageMatches($bracket, 'main', 2)[0]);

        self::assertSame(409, $status);
        self::assertSame('Les deux équipes de cette rencontre ne sont pas encore connues.', self::errorOf($body));
    }

    public function testFriendlyTournamentDoesNotTouchTheRankingUntilItCounts(): void
    {
        $tournament = $this->createTournament(['countsForRanking' => false]);
        [$first] = $this->addSoloTeams($tournament, 2);
        [, $bracket] = $this->start($tournament);
        $this->play(self::stageMatches($bracket, 'main', 1)[0]);
        $before = $this->statsOf($first, $this->solo);

        [$status] = $this->request('PATCH', '/api/tournaments/'.$tournament['id'], ['countsForRanking' => true], $this->adminToken());
        $after = $this->statsOf($first, $this->solo);

        self::assertSame(0, (int) $before?->getMatches());
        self::assertSame(200, $status);
        self::assertSame(1, $after->getMatches());
    }

    public function testRoundRobinPlaysEveryPairAndRanksTheTable(): void
    {
        $tournament = $this->createTournament(['format' => 'round_robin']);
        $this->addSoloTeams($tournament, 4);
        [, $bracket] = $this->start($tournament);
        $league = self::stageMatches($bracket, 'league');
        self::assertCount(6, $league);

        $champion = $bracket['teams'][0]['id'];
        foreach ($league as $match) {
            $winner = $match['teamA'] === $champion ? 'a' : ($match['teamB'] === $champion ? 'b' : 'a');
            $this->play($match, $winner, 10, $match['teamA'] === $champion || $match['teamB'] === $champion ? 0 : 9);
        }
        $bracket = $this->bracket($tournament);

        self::assertSame('finished', $bracket['status']);
        self::assertSame($champion, $bracket['winner']);
        self::assertSame($champion, $bracket['standings'][0]['team']);
        self::assertSame(3, $bracket['standings'][0]['wins']);
        self::assertSame(30, $bracket['standings'][0]['goalDifference']);
    }

    public function testRandomFormationDrawsTeamsFromParticipants(): void
    {
        $duo = $this->createMode('2v2', 2);
        $players = array_map(fn (string $name): Player => $this->createPlayer($name), ['a1', 'a2', 'a3', 'a4', 'a5']);
        $tournament = $this->createTournament([
            'teamFormation' => 'random',
            'participants' => array_map($this->iri(...), $players),
        ], $duo);

        [$team] = $this->addTeam($tournament, [$players[0], $players[1]]);
        [$odd, $oddBody] = $this->start($tournament);
        $this->request('PATCH', '/api/tournaments/'.$tournament['id'], ['participants' => array_map($this->iri(...), \array_slice($players, 0, 4))], $this->adminToken());
        [$status, $bracket] = $this->start($tournament);

        self::assertSame(409, $team);
        self::assertSame(409, $odd);
        self::assertStringContainsString('multiple de 2', self::errorOf($oddBody));
        self::assertSame(200, $status);
        self::assertCount(2, $bracket['teams']);
        self::assertCount(2, $bracket['teams'][0]['players']);
    }

    public function testRandomTeamsCanBeDrawnBeforeTheStartAndAreKept(): void
    {
        $duo = $this->createMode('2v2', 2);
        $players = array_map(fn (string $name): Player => $this->createPlayer($name), ['b1', 'b2', 'b3', 'b4', 'b5', 'b6']);
        $tournament = $this->createTournament([
            'teamFormation' => 'random',
            'participants' => array_map($this->iri(...), $players),
        ], $duo);
        $draw = fn (?string $token = null): array => $this->request('POST', '/api/tournaments/'.$tournament['id'].'/draw', null, $token ?? $this->adminToken());
        $composition = static function (array $bracket): array {
            $teams = array_map(static function (array $team): string {
                $ids = array_column($team['players'], 'id');
                sort($ids);

                return implode(',', $ids);
            }, $bracket['teams']);
            sort($teams);

            return $teams;
        };

        [$member] = $draw($this->memberToken());
        [$status, $drawn] = $draw();
        [$again, $redrawn] = $draw();
        [, $started] = $this->start($tournament);
        [$late] = $draw();

        self::assertSame(403, $member);
        self::assertSame(200, $status);
        self::assertCount(3, $drawn['teams']);
        self::assertSame(200, $again);
        self::assertCount(3, $redrawn['teams']);
        self::assertSame($composition($redrawn), $composition($started));
        self::assertSame(409, $late);
    }

    public function testChangingParticipantsClearsTheDrawnTeams(): void
    {
        $duo = $this->createMode('2v2', 2);
        $players = array_map(fn (string $name): Player => $this->createPlayer($name), ['c1', 'c2', 'c3', 'c4', 'c5', 'c6']);
        $tournament = $this->createTournament([
            'teamFormation' => 'random',
            'participants' => array_map($this->iri(...), \array_slice($players, 0, 4)),
        ], $duo);
        $this->request('POST', '/api/tournaments/'.$tournament['id'].'/draw', null, $this->adminToken());

        $this->request('PATCH', '/api/tournaments/'.$tournament['id'], ['participants' => array_map($this->iri(...), $players)], $this->adminToken());
        $cleared = $this->bracket($tournament);
        [$status, $started] = $this->start($tournament);
        [$seeded] = $this->request('POST', '/api/tournaments/'.$this->createTournament()['id'].'/draw', null, $this->adminToken());

        self::assertCount(0, $cleared['teams']);
        self::assertSame(200, $status);
        self::assertCount(3, $started['teams']);
        self::assertSame(409, $seeded);
    }

    public function testStartedTournamentLocksItsSetup(): void
    {
        $tournament = $this->createTournament();
        [$alone] = $this->start($tournament);
        $this->addSoloTeams($tournament, 2);
        [$started] = $this->start($tournament);
        [$again] = $this->start($tournament);
        [$lateTeam] = $this->addTeam($tournament, [$this->createPlayer('retard')]);
        [$format] = $this->request('PATCH', '/api/tournaments/'.$tournament['id'], ['format' => 'round_robin'], $this->adminToken());
        [$rename, $renamed] = $this->request('PATCH', '/api/tournaments/'.$tournament['id'], ['name' => 'Coupe du printemps'], $this->adminToken());

        self::assertSame(409, $alone);
        self::assertSame(200, $started);
        self::assertSame(409, $again);
        self::assertSame(409, $lateTeam);
        self::assertSame(409, $format);
        self::assertSame(200, $rename);
        self::assertSame('Coupe du printemps', $renamed['name']);
    }

    public function testDeletingATournamentRemovesItsGamesAndRestoresTheRanking(): void
    {
        $tournament = $this->createTournament();
        [$first] = $this->addSoloTeams($tournament, 2);
        [, $bracket] = $this->start($tournament);
        $this->play(self::stageMatches($bracket, 'main', 1)[0]);
        [, $games] = $this->request('GET', '/api/game_matches?tournament='.$tournament['id']);
        $played = $this->statsOf($first, $this->solo)->getMatches();

        [$status] = $this->request('DELETE', '/api/tournaments/'.$tournament['id'], null, $this->adminToken());
        [, $after] = $this->request('GET', '/api/game_matches');

        self::assertSame(1, $games['totalItems']);
        self::assertSame($tournament['id'], $games['member'][0]['tournamentMatch']['tournament']['id']);
        self::assertSame(1, $played);
        self::assertSame(204, $status);
        self::assertSame(0, $after['totalItems']);
        self::assertSame(0, (int) $this->statsOf($first, $this->solo)?->getMatches());
    }

    /**
     * @param array<string, mixed> $tournament tournoi
     * @return void
     */
    private function playGroup(array $tournament, int $group): void
    {
        foreach (self::stageMatches($this->bracket($tournament), 'group') as $match) {
            if ($group === $match['group']) {
                [$status] = $this->play($match);
                self::assertSame(201, $status);
            }
        }
    }

    public function testGroupsNeedTheirSetup(): void
    {
        [$status, $body] = $this->request('POST', '/api/tournaments', [
            'name' => 'Poules',
            'mode' => $this->iri($this->solo),
            'format' => 'groups_knockout',
        ], $this->adminToken());

        self::assertSame(422, $status);
        self::assertSame('Indiquez le nombre de poules.', self::errorOf($body));
    }

    public function testGroupWinnersCrossIntoTheKnockoutUpToTheTitle(): void
    {
        $tournament = $this->createTournament(['format' => 'groups_knockout', 'groupCount' => 2, 'qualifiersPerGroup' => 2]);
        $this->addSoloTeams($tournament, 6);
        [, $bracket] = $this->start($tournament);

        self::assertCount(6, self::stageMatches($bracket, 'group'));
        self::assertCount(3, self::stageMatches($bracket, 'main'));
        self::assertSame(['a' => ['group' => 1, 'rank' => 1], 'b' => ['group' => 2, 'rank' => 2]], self::stageMatches($bracket, 'main', 1)[0]['sources']);
        self::assertSame([3, 3], array_map(static fn (array $group): int => \count($group['standings']), $bracket['groups']));

        $this->playGroup($tournament, 1);
        $bracket = $this->bracket($tournament);
        [$semi, $otherSemi] = self::stageMatches($bracket, 'main', 1);
        $groupOne = $bracket['groups'][0];
        self::assertTrue($groupOne['complete']);
        self::assertSame($groupOne['standings'][0]['team'], $semi['teamA']);
        self::assertSame($groupOne['standings'][1]['team'], $otherSemi['teamB']);
        self::assertNull($semi['teamB']);

        $this->playGroup($tournament, 2);
        $bracket = $this->bracket($tournament);
        $groupTwo = $bracket['groups'][1];
        [$semi, $otherSemi] = self::stageMatches($bracket, 'main', 1);
        self::assertSame($groupTwo['standings'][1]['team'], $semi['teamB']);
        self::assertSame($groupTwo['standings'][0]['team'], $otherSemi['teamA']);

        $this->play($semi);
        $this->play($otherSemi);
        [, $bracket] = $this->play(self::stageMatches($this->bracket($tournament), 'main', 2)[0]);

        self::assertSame('finished', $bracket['status']);
        self::assertSame($semi['teamA'], $bracket['winner']);
    }

    public function testGroupResultCannotChangeOnceItsKnockoutMatchIsPlayed(): void
    {
        $tournament = $this->createTournament(['format' => 'groups_knockout', 'groupCount' => 2, 'qualifiersPerGroup' => 1]);
        $this->addSoloTeams($tournament, 4);
        $this->start($tournament);
        $this->playGroup($tournament, 1);
        $this->playGroup($tournament, 2);
        $bracket = $this->bracket($tournament);
        $this->play(self::stageMatches($bracket, 'main', 1)[0]);
        $groupMatch = self::stageMatches($bracket, 'group')[0];

        [$status, $body] = $this->request('POST', '/api/tournament_matches/'.$groupMatch['id'].'/reset', null, $this->adminToken());

        self::assertSame(409, $status);
        self::assertStringContainsString('phase finale a déjà commencé', self::errorOf($body));
    }

    public function testQualifiersBeyondAPowerOfTwoGetByesOnceTheirGroupEnds(): void
    {
        $tournament = $this->createTournament(['format' => 'groups_knockout', 'groupCount' => 3, 'qualifiersPerGroup' => 2]);
        $this->addSoloTeams($tournament, 6);
        [, $bracket] = $this->start($tournament);
        $byes = array_values(array_filter(self::stageMatches($bracket, 'main', 1), static fn (array $match): bool => 'bye' === $match['status']));
        self::assertCount(2, $byes);
        self::assertNull($byes[0]['winner']);

        foreach ([1, 2, 3] as $group) {
            $this->playGroup($tournament, $group);
        }
        $bracket = $this->bracket($tournament);
        $byes = array_values(array_filter(self::stageMatches($bracket, 'main', 1), static fn (array $match): bool => 'bye' === $match['status']));

        foreach ($byes as $bye) {
            self::assertNotNull($bye['winner']);
            $next = array_values(array_filter(self::stageMatches($bracket, 'main', 2), static fn (array $match): bool => $match['id'] === $bye['nextMatch']))[0];
            self::assertContains($bye['winner'], [$next['teamA'], $next['teamB']]);
        }
    }

    public function testGroupsNeedTwoTeamsEach(): void
    {
        $tournament = $this->createTournament(['format' => 'groups_knockout', 'groupCount' => 2, 'qualifiersPerGroup' => 1]);
        $this->addSoloTeams($tournament, 3);

        [$status, $body] = $this->start($tournament);

        self::assertSame(409, $status);
        self::assertSame('Il faut au moins 4 équipes pour former 2 poules.', self::errorOf($body));
    }

    public function testModeUsedByATournamentCannotBeDeleted(): void
    {
        $this->createTournament();

        [$status, $body] = $this->request('DELETE', $this->iri($this->solo), null, $this->adminToken());

        self::assertSame(409, $status);
        self::assertSame('Impossible de supprimer un mode utilisé par un tournoi.', self::errorOf($body));
    }
}
