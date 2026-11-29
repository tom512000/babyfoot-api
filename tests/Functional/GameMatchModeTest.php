<?php

namespace App\Tests\Functional;

use App\Entity\GameMatchMode;
use DateTime;

final class GameMatchModeTest extends ApiTestCase
{
    public function testAdminCreatesAMode(): void
    {
        [$status, $body] = $this->request('POST', '/api/game_match_modes', [
            'name' => '2v2', 'description' => 'Doubles', 'teamPlayerNumber' => 2, 'winPoints' => 12, 'losePoints' => -6,
        ], $this->adminToken());

        self::assertSame(201, $status);
        self::assertSame(4, $body['totalPlayerNumber']);
        self::assertSame(12, $body['winPoints']);
    }

    public function testTotalPlayerNumberIsNotWritable(): void
    {
        [, $body] = $this->request('POST', '/api/game_match_modes', [
            'name' => '1v1', 'teamPlayerNumber' => 1, 'winPoints' => 10, 'losePoints' => -5, 'totalPlayerNumber' => 99,
        ], $this->adminToken());

        self::assertSame(2, $body['totalPlayerNumber']);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidModeProvider(): iterable
    {
        $valid = ['name' => 'Nouveau', 'teamPlayerNumber' => 1, 'winPoints' => 10, 'losePoints' => -5];
        yield 'nom vide' => [['name' => ''] + $valid, 'name'];
        yield 'équipe vide' => [['teamPlayerNumber' => 0] + $valid, 'teamPlayerNumber'];
        yield 'équipe trop grande' => [['teamPlayerNumber' => 5] + $valid, 'teamPlayerNumber'];
        yield 'défaite plus rentable que victoire' => [['losePoints' => 10] + $valid, 'losePoints'];
        yield 'points de victoire négatifs' => [['winPoints' => -1] + $valid, 'winPoints'];
        yield 'nom déjà pris' => [['name' => '1v1'] + $valid, 'name'];
    }

    /** @param array<string, mixed> $payload */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidModeProvider')]
    public function testInvalidModeIsRejected(array $payload, string $field): void
    {
        $this->createMode('1v1');

        [$status, $body] = $this->request('POST', '/api/game_match_modes', $payload, $this->adminToken());

        self::assertSame(422, $status);
        self::assertContains($field, array_column($body['violations'], 'propertyPath'));
    }

    public function testChangingPointsIsRetroactive(): void
    {
        $mode = $this->createMode('1v1', 1, 10, -5);
        $alice = $this->createPlayer('alice');
        $bob = $this->createPlayer('bob');
        $this->createMatch($mode, [$alice], [$bob]);
        $this->createMatch($mode, [$alice], [$bob]);

        [$status] = $this->request('PATCH', $this->iri($mode), ['winPoints' => 25], $this->adminToken());

        self::assertSame(200, $status);
        self::assertSame(50, $this->statsOf($alice, $mode)->getCurrentPoints());
    }

    public function testTeamSizeIsLockedOnceMatchesExist(): void
    {
        $mode = $this->createMode('1v1');
        $this->createMatch($mode, [$this->createPlayer('alice')], [$this->createPlayer('bob')]);

        [$status, $body] = $this->request('PATCH', $this->iri($mode), ['teamPlayerNumber' => 2], $this->adminToken());

        self::assertSame(409, $status);
        self::assertStringContainsString('ne peut plus changer', self::errorOf($body));
    }

    public function testTeamSizeCanChangeWithoutMatches(): void
    {
        $mode = $this->createMode('1v1');

        [$status, $body] = $this->request('PATCH', $this->iri($mode), ['teamPlayerNumber' => 2], $this->adminToken());

        self::assertSame(200, $status);
        self::assertSame(4, $body['totalPlayerNumber']);
    }

    public function testModeWithMatchesCannotBeDeleted(): void
    {
        $mode = $this->createMode('1v1');
        $this->createMatch($mode, [$this->createPlayer('alice')], [$this->createPlayer('bob')]);

        [$status] = $this->request('DELETE', $this->iri($mode), null, $this->adminToken());

        self::assertSame(409, $status);
    }

    public function testEmptyModeCanBeDeleted(): void
    {
        $mode = $this->createMode('1v1');

        [$status] = $this->request('DELETE', $this->iri($mode), null, $this->adminToken());

        self::assertSame(204, $status);
        $this->em()->clear();
        self::assertNull($this->em()->find(GameMatchMode::class, $mode->getId()));
    }

    public function testLeaderboard(): void
    {
        $this->createDefaultRanks();
        $mode = $this->createMode('1v1', 1, 10, -5);
        $alice = $this->createPlayer('alice');
        $bob = $this->createPlayer('bob');
        $carl = $this->createPlayer('carl');
        $this->createMatch($mode, [$alice], [$bob], new DateTime('-3 hours'));
        $this->createMatch($mode, [$alice], [$carl], new DateTime('-2 hours'));
        $this->createMatch($mode, [$carl], [$bob], new DateTime('-1 hour'));

        [$status, $rows] = $this->request('GET', '/api/game_match_modes/'.$mode->getId().'/leaderboard');

        self::assertSame(200, $status);
        self::assertSame(['alice', 'carl', 'bob'], array_column(array_column($rows, 'player'), 'nickname'));
        self::assertSame([1, 2, 3], array_column($rows, 'position'));
        self::assertSame(20, $rows[0]['points']['currentPoints']);
        self::assertSame('Or', $rows[0]['rank']['name']);
        self::assertSame(2, $rows[0]['wins']);
        self::assertSame(['wins' => 1, 'losses' => 1, 'matches' => 2], array_intersect_key($rows[1], ['wins' => 0, 'losses' => 0, 'matches' => 0]));
        self::assertNull($rows[0]['player']['avatar']);
    }

    public function testLeaderboardHidesArchivedPlayers(): void
    {
        $mode = $this->createMode('1v1');
        $alice = $this->createPlayer('alice');
        $this->createMatch($mode, [$alice], [$this->createPlayer('bob')]);
        $alice->setArchived(true);
        $this->em()->flush();

        [, $rows] = $this->request('GET', '/api/game_match_modes/'.$mode->getId().'/leaderboard');

        self::assertSame(['bob'], array_column(array_column($rows, 'player'), 'nickname'));
    }

    public function testLeaderboardWorksWithoutRanks(): void
    {
        $mode = $this->createMode('1v1');
        $this->createMatch($mode, [$this->createPlayer('alice')], [$this->createPlayer('bob')]);

        [$status, $rows] = $this->request('GET', '/api/game_match_modes/'.$mode->getId().'/leaderboard');

        self::assertSame(200, $status);
        self::assertNull($rows[0]['rank']);
    }

    public function testLeaderboardOfUnknownModeIs404(): void
    {
        self::assertSame(404, $this->request('GET', '/api/game_match_modes/00000000-0000-0000-0000-000000000000/leaderboard')[0]);
        self::assertSame(404, $this->request('GET', '/api/game_match_modes/pas-un-uuid/leaderboard')[0]);
    }
}
