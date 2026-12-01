<?php

namespace App\Tests\Functional;

use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use App\Entity\Player;
use App\Entity\Regulation;
use DateTime;

final class GameMatchTest extends ApiTestCase
{
    private GameMatchMode $mode;
    private Player $alice;
    private Player $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultRanks();
        $this->mode = $this->createMode('1v1', 1, 10, -5);
        $this->alice = $this->createPlayer('alice');
        $this->bob = $this->createPlayer('bob');
    }

    /**
     * @param list<Player> $winners
     * @param list<Player> $losers
     *
     * @return array<string, mixed>
     */
    private function payload(array $winners, array $losers, int $scoreWinners = 10, int $scoreLosers = 4, ?GameMatchMode $mode = null): array
    {
        return [
            'mode' => $this->iri($mode ?? $this->mode),
            'winners' => array_map($this->iri(...), $winners),
            'losers' => array_map($this->iri(...), $losers),
            'scoreWinners' => $scoreWinners,
            'scoreLosers' => $scoreLosers,
        ];
    }

    public function testMemberRecordsAMatchAndStatsAreUpdated(): void
    {
        [$status, $body] = $this->request('POST', '/api/game_matches', $this->payload([$this->alice], [$this->bob]), $this->memberToken());

        self::assertSame(201, $status);
        self::assertSame('Code « Tests »', $body['createdBy']);
        self::assertSame('alice', $body['winners'][0]['nickname']);
        self::assertSame('1v1', $body['mode']['name']);

        $alice = $this->statsOf($this->alice, $this->mode);
        self::assertSame(10, $alice->getCurrentPoints());
        self::assertSame(1, $alice->getWins());
        self::assertSame('Argent', $alice->getRank()->getName());

        $bob = $this->statsOf($this->bob, $this->mode);
        self::assertSame(0, $bob->getCurrentPoints());
        self::assertSame(1, $bob->getLosses());
        self::assertSame('Bronze', $bob->getRank()->getName());
    }

    public function testPlayedDateDefaultsToNowAndCanBeSet(): void
    {
        $token = $this->memberToken();

        [, $default] = $this->request('POST', '/api/game_matches', $this->payload([$this->alice], [$this->bob]), $token);
        [, $dated] = $this->request('POST', '/api/game_matches', $this->payload([$this->alice], [$this->bob]) + ['playedDate' => '2026-01-15T12:00:00+01:00'], $token);

        self::assertEqualsWithDelta(time(), (new DateTime($default['playedDate']))->getTimestamp(), 60);
        self::assertSame('2026-01-15', substr($dated['playedDate'], 0, 10));
    }

    public function testMatchCanReferenceARegulation(): void
    {
        $regulation = $this->save((new Regulation())->setName('Officiel'));

        [$status, $body] = $this->request('POST', '/api/game_matches', $this->payload([$this->alice], [$this->bob]) + ['regulation' => '/api/regulations/'.$regulation->getId()], $this->memberToken());

        self::assertSame(201, $status);
        self::assertSame('Officiel', $body['regulation']['name']);
    }

    /** @return iterable<string, array{\Closure(self): array<string, mixed>, string}> */
    public static function invalidMatchProvider(): iterable
    {
        yield 'même joueur dans les deux équipes' => [fn (self $t) => $t->payload([$t->alice], [$t->alice]), 'alice ne peut pas jouer dans les deux équipes.'];
        yield 'équipe incomplète' => [fn (self $t) => $t->payload([$t->alice], []), 'Chaque équipe doit compter 1 joueur(s) en mode « 1v1 ».'];
        yield 'équipe trop grande' => [fn (self $t) => $t->payload([$t->alice, $t->bob], [$t->createPlayer('carl')]), 'Chaque équipe doit compter 1 joueur(s) en mode « 1v1 ».'];
        yield 'score des perdants supérieur' => [fn (self $t) => $t->payload([$t->alice], [$t->bob], 3, 10), 'Le score des gagnants doit être strictement supérieur à celui des perdants.'];
        yield 'égalité' => [fn (self $t) => $t->payload([$t->alice], [$t->bob], 5, 5), 'Le score des gagnants doit être strictement supérieur à celui des perdants.'];
        yield 'score négatif' => [fn (self $t) => $t->payload([$t->alice], [$t->bob], 10, -1), ''];
        yield 'sans mode' => [fn (self $t) => array_diff_key($t->payload([$t->alice], [$t->bob]), ['mode' => 1]), 'Le mode de jeu est obligatoire.'];
        yield 'date future' => [fn (self $t) => $t->payload([$t->alice], [$t->bob]) + ['playedDate' => (new DateTime('+2 days'))->format(DATE_ATOM)], 'Un match ne peut pas être daté dans le futur.'];
    }

    /** @param \Closure(self): array<string, mixed> $payload */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidMatchProvider')]
    public function testInvalidMatchIsRejected(\Closure $payload, string $message): void
    {
        [$status, $body] = $this->request('POST', '/api/game_matches', $payload($this), $this->memberToken());

        self::assertSame(422, $status);
        if ('' !== $message) {
            self::assertContains($message, array_column($body['violations'], 'message'));
        }
        self::assertSame(0, $this->em()->getRepository(GameMatch::class)->count([]));
    }

    public function testArchivedPlayerCannotJoinANewMatch(): void
    {
        $carl = $this->createPlayer('carl', archived: true);

        [$status, $body] = $this->request('POST', '/api/game_matches', $this->payload([$carl], [$this->bob]), $this->memberToken());

        self::assertSame(422, $status);
        self::assertSame('carl est archivé et ne peut plus jouer.', self::errorOf($body));
    }

    public function testUnknownPlayerIriIsRejected(): void
    {
        $payload = $this->payload([$this->alice], [$this->bob]);
        $payload['losers'] = ['/api/players/00000000-0000-0000-0000-000000000000'];

        [$status] = $this->request('POST', '/api/game_matches', $payload, $this->memberToken());

        self::assertSame(400, $status);
    }

    public function testMalformedModeIriIsRejected(): void
    {
        $payload = $this->payload([$this->alice], [$this->bob]);
        $payload['mode'] = '/api/game_match_modes/not-a-uuid';

        [$status] = $this->request('POST', '/api/game_matches', $payload, $this->memberToken());

        self::assertSame(400, $status);
    }

    public function testAdminCorrectsAMatchAndStatsFollow(): void
    {
        $match = $this->createMatch($this->mode, [$this->alice], [$this->bob]);

        [$status] = $this->request('PATCH', $this->iri($match), [
            'winners' => [$this->iri($this->bob)],
            'losers' => [$this->iri($this->alice)],
        ], $this->adminToken());

        self::assertSame(200, $status);
        self::assertSame(10, $this->statsOf($this->bob, $this->mode)->getCurrentPoints());
        self::assertSame(0, $this->statsOf($this->alice, $this->mode)->getCurrentPoints());
        self::assertSame(0, $this->statsOf($this->alice, $this->mode)->getWins());
    }

    public function testMovingAMatchToAnotherModeRecomputesBothModes(): void
    {
        $other = $this->createMode('Tournoi', 1, 50, 0);
        $match = $this->createMatch($this->mode, [$this->alice], [$this->bob]);

        [$status] = $this->request('PATCH', $this->iri($match), ['mode' => $this->iri($other)], $this->adminToken());

        self::assertSame(200, $status);
        self::assertNull($this->statsOf($this->alice, $this->mode));
        self::assertSame(50, $this->statsOf($this->alice, $other)->getCurrentPoints());
    }

    public function testAdminDeletesAMatchAndStatsFollow(): void
    {
        $first = $this->createMatch($this->mode, [$this->alice], [$this->bob], new DateTime('-2 days'));
        $this->createMatch($this->mode, [$this->alice], [$this->bob], new DateTime('-1 day'));
        self::assertSame(20, $this->statsOf($this->alice, $this->mode)->getCurrentPoints());

        [$status] = $this->request('DELETE', $this->iri($first), null, $this->adminToken());

        self::assertSame(204, $status);
        self::assertSame(10, $this->statsOf($this->alice, $this->mode)->getCurrentPoints());
        self::assertSame(1, $this->statsOf($this->alice, $this->mode)->getWins());
    }

    public function testDeletingTheOnlyMatchRemovesLeaderboardLines(): void
    {
        $match = $this->createMatch($this->mode, [$this->alice], [$this->bob]);

        $this->request('DELETE', $this->iri($match), null, $this->adminToken());

        self::assertNull($this->statsOf($this->alice, $this->mode));
        self::assertNull($this->statsOf($this->bob, $this->mode));
    }

    public function testListIsSortedFromNewestAndFilterable(): void
    {
        $carl = $this->createPlayer('carl');
        $old = $this->createMatch($this->mode, [$this->alice], [$this->bob], new DateTime('-3 days'));
        $recent = $this->createMatch($this->mode, [$carl], [$this->alice], new DateTime('-1 day'));
        $other = $this->createMode('Autre', 1);
        $this->createMatch($other, [$this->bob], [$carl]);

        [, $all] = $this->request('GET', '/api/game_matches');
        [, $byMode] = $this->request('GET', '/api/game_matches?mode='.$this->mode->getId());
        [, $byPlayer] = $this->request('GET', '/api/game_matches?player='.$this->alice->getId());
        [, $byBoth] = $this->request('GET', '/api/game_matches?player='.$carl->getId().'&mode='.$other->getId());
        [$badStatus] = $this->request('GET', '/api/game_matches?player=pas-un-uuid');

        self::assertSame(3, $all['totalItems']);
        self::assertSame(2, $byMode['totalItems']);
        self::assertSame((string) $recent->getId(), $byMode['member'][0]['id']);
        self::assertSame((string) $old->getId(), $byMode['member'][1]['id']);
        self::assertSame(2, $byPlayer['totalItems']);
        self::assertSame(1, $byBoth['totalItems']);
        self::assertSame(422, $badStatus);
    }

    public function testItemIsPublic(): void
    {
        $match = $this->createMatch($this->mode, [$this->alice], [$this->bob]);

        [$status, $body] = $this->request('GET', $this->iri($match));

        self::assertSame(200, $status);
        self::assertSame(10, $body['scoreWinners']);
        self::assertSame('bob', $body['losers'][0]['nickname']);
    }

    public function testTwoVersusTwo(): void
    {
        $duo = $this->createMode('2v2', 2, 8, -4);
        $carl = $this->createPlayer('carl');
        $dave = $this->createPlayer('dave');

        [$status] = $this->request('POST', '/api/game_matches', $this->payload([$this->alice, $this->bob], [$carl, $dave], 10, 9, $duo), $this->memberToken());

        self::assertSame(201, $status);
        self::assertSame(8, $this->statsOf($this->bob, $duo)->getCurrentPoints());
        self::assertSame(1, $this->statsOf($dave, $duo)->getLosses());
    }
}
