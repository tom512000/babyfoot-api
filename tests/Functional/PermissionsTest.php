<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Matrice des droits : anonyme / membre / admin, sur chaque route de l'API.
 */
final class PermissionsTest extends ApiTestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function publicReadProvider(): iterable
    {
        yield 'modes' => ['GET', '/api/game_match_modes'];
        yield 'rangs' => ['GET', '/api/ranks'];
        yield 'matchs' => ['GET', '/api/game_matches'];
        yield 'joueurs' => ['GET', '/api/players'];
        yield 'règlements' => ['GET', '/api/regulations'];
        yield 'règles' => ['GET', '/api/rules'];
    }

    #[DataProvider('publicReadProvider')]
    public function testAnonymousCanRead(string $method, string $uri): void
    {
        [$status] = $this->request($method, $uri);

        self::assertSame(200, $status);
    }

    /** @return iterable<string, array{string, string, int, int, int}> méthode, route, anonyme, membre, admin */
    public static function writeProvider(): iterable
    {
        yield 'créer un joueur' => ['POST', '/api/players', 401, 201, 201];
        yield 'créer un mode' => ['POST', '/api/game_match_modes', 401, 403, 201];
        yield 'créer un rang' => ['POST', '/api/ranks', 401, 403, 201];
        yield 'créer un règlement' => ['POST', '/api/regulations', 401, 403, 201];
        yield 'créer une règle' => ['POST', '/api/rules', 401, 403, 201];
        yield 'lister les codes' => ['GET', '/api/access_codes', 401, 403, 200];
        yield 'créer un code' => ['POST', '/api/access_codes', 401, 403, 201];
        yield 'lister les fichiers' => ['GET', '/api/files', 401, 403, 200];
    }

    #[DataProvider('writeProvider')]
    public function testWriteAccess(string $method, string $uri, int $anonymous, int $member, int $admin): void
    {
        $body = static fn (int $slot) => 'POST' !== $method ? null : match ($uri) {
            '/api/players' => ['nickname' => 'joueur-'.$slot],
            '/api/game_match_modes' => ['name' => 'mode-'.$slot, 'teamPlayerNumber' => 1, 'winPoints' => 10, 'losePoints' => -5],
            '/api/ranks' => ['name' => 'rang-'.$slot, 'minPoints' => $slot * 100, 'maxPoints' => $slot * 100 + 99],
            '/api/regulations' => ['name' => 'Règlement'],
            '/api/rules' => ['name' => 'Règle'],
            '/api/access_codes' => ['label' => 'Code'],
        };

        $memberToken = $this->memberToken();
        $adminToken = $this->adminToken();

        self::assertSame($anonymous, $this->request($method, $uri, $body(1))[0], 'anonyme');
        self::assertSame($member, $this->request($method, $uri, $body(2), $memberToken)[0], 'membre');
        self::assertSame($admin, $this->request($method, $uri, $body(3), $adminToken)[0], 'admin');
    }

    public function testItemWriteAccess(): void
    {
        $mode = $this->createMode();
        $rank = $this->createRank('Bronze', 0, 10);
        $alice = $this->createPlayer('alice');
        $bob = $this->createPlayer('bob');
        $match = $this->createMatch($mode, [$alice], [$bob]);
        $member = $this->memberToken();

        $cases = [
            ['PATCH', $this->iri($match), ['scoreLosers' => 2]],
            ['DELETE', $this->iri($match), null],
            ['PATCH', $this->iri($mode), ['description' => 'x']],
            ['DELETE', $this->iri($rank), null],
            ['PATCH', $this->iri($rank), ['name' => 'x']],
            ['DELETE', $this->iri($alice), null],
        ];
        foreach ($cases as [$method, $uri, $body]) {
            self::assertSame(401, $this->request($method, $uri, $body)[0], "anonyme $method $uri");
            self::assertSame(403, $this->request($method, $uri, $body, $member)[0], "membre $method $uri");
        }

        self::assertSame(200, $this->request('PATCH', $this->iri($bob), ['firstName' => 'Bob'], $member)[0], 'un membre peut modifier un joueur');
    }

    public function testAdminCanDoEverythingAMemberCan(): void
    {
        $admin = $this->adminToken();
        $mode = $this->createMode();

        [$status] = $this->request('POST', '/api/players', ['nickname' => 'alice'], $admin);
        self::assertSame(201, $status);
        $alice = $this->em()->getRepository(\App\Entity\Player::class)->findOneBy(['nickname' => 'alice']);
        $bob = $this->createPlayer('bob');

        [$status] = $this->request('POST', '/api/game_matches', [
            'mode' => $this->iri($mode), 'winners' => [$this->iri($alice)], 'losers' => [$this->iri($bob)], 'scoreWinners' => 10, 'scoreLosers' => 0,
        ], $admin);
        self::assertSame(201, $status);
    }
}
