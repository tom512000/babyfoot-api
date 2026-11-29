<?php

namespace App\Tests\Functional;

final class RankTest extends ApiTestCase
{
    public function testListIsSortedByPoints(): void
    {
        $this->createRank('Or', 20, 29);
        $this->createRank('Bronze', 0, 9);
        $this->createRank('Argent', 10, 19);

        [, $body] = $this->request('GET', '/api/ranks');

        self::assertSame(['Bronze', 'Argent', 'Or'], array_column($body['member'], 'name'));
    }

    public function testOverlappingRankIsRejected(): void
    {
        $this->createRank('Bronze', 0, 99);

        [$status, $body] = $this->request('POST', '/api/ranks', ['name' => 'Argent', 'minPoints' => 50, 'maxPoints' => 150], $this->adminToken());

        self::assertSame(422, $status);
        self::assertStringContainsString('Bronze', self::errorOf($body));
    }

    public function testRankCanBeEditedWithoutOverlappingItself(): void
    {
        $rank = $this->createRank('Bronze', 0, 99);

        [$status] = $this->request('PATCH', $this->iri($rank), ['maxPoints' => 120], $this->adminToken());

        self::assertSame(200, $status);
    }

    public function testMaxMustNotBeBelowMin(): void
    {
        [$status, $body] = $this->request('POST', '/api/ranks', ['name' => 'X', 'minPoints' => 50, 'maxPoints' => 10], $this->adminToken());

        self::assertSame(422, $status);
        self::assertContains('maxPoints', array_column($body['violations'], 'propertyPath'));
    }

    public function testCreatingARankReassignsPlayers(): void
    {
        $this->createRank('Bronze', 0, 1000);
        $mode = $this->createMode('1v1', 1, 30);
        $alice = $this->createPlayer('alice');
        $this->createMatch($mode, [$alice], [$this->createPlayer('bob')]);
        $admin = $this->adminToken();

        $this->request('PATCH', '/api/ranks/'.$this->statsOf($alice, $mode)->getRank()->getId(), ['maxPoints' => 19], $admin);
        [$status] = $this->request('POST', '/api/ranks', ['name' => 'Argent', 'minPoints' => 20, 'maxPoints' => 1000], $admin);

        self::assertSame(201, $status);
        self::assertSame('Argent', $this->statsOf($alice, $mode)->getRank()->getName());
    }

    public function testDeletingARankReassignsPlayers(): void
    {
        $this->createRank('Bronze', 0, 19);
        $silver = $this->createRank('Argent', 20, 1000);
        $mode = $this->createMode('1v1', 1, 30);
        $alice = $this->createPlayer('alice');
        $this->createMatch($mode, [$alice], [$this->createPlayer('bob')]);
        self::assertSame('Argent', $this->statsOf($alice, $mode)->getRank()->getName());

        [$status] = $this->request('DELETE', $this->iri($silver), null, $this->adminToken());

        self::assertSame(204, $status);
        self::assertSame('Bronze', $this->statsOf($alice, $mode)->getRank()->getName());
    }

    public function testDeletingTheLastRankLeavesPlayersWithoutRank(): void
    {
        $rank = $this->createRank('Unique', 0, 1000);
        $mode = $this->createMode('1v1');
        $alice = $this->createPlayer('alice');
        $this->createMatch($mode, [$alice], [$this->createPlayer('bob')]);

        [$status] = $this->request('DELETE', $this->iri($rank), null, $this->adminToken());

        self::assertSame(204, $status);
        self::assertNull($this->statsOf($alice, $mode)->getRank());
    }
}
