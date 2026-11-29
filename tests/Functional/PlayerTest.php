<?php

namespace App\Tests\Functional;

use App\Entity\Player;

final class PlayerTest extends ApiTestCase
{
    public function testMemberCreatesAPlayer(): void
    {
        [$status, $body] = $this->request('POST', '/api/players', ['nickname' => ' zizou ', 'firstName' => 'Zinedine'], $this->memberToken());

        self::assertSame(201, $status);
        self::assertSame('zizou', $body['nickname']);
        self::assertFalse($body['archived']);
    }

    public function testNicknameIsRequiredAndUnique(): void
    {
        $this->createPlayer('zizou');
        $token = $this->memberToken();

        [$missing, $missingBody] = $this->request('POST', '/api/players', ['firstName' => 'Anonyme'], $token);
        [$duplicate, $duplicateBody] = $this->request('POST', '/api/players', ['nickname' => 'zizou'], $token);

        self::assertSame(422, $missing);
        self::assertSame('Le pseudo est obligatoire.', self::errorOf($missingBody));
        self::assertSame(422, $duplicate);
        self::assertSame('Ce pseudo est déjà pris.', self::errorOf($duplicateBody));
    }

    public function testMemberCannotCreateAnArchivedPlayer(): void
    {
        [$status] = $this->request('POST', '/api/players', ['nickname' => 'fantome', 'archived' => true], $this->memberToken());

        self::assertSame(403, $status);
    }

    public function testMemberEditsAPlayerButCannotArchiveIt(): void
    {
        $player = $this->createPlayer('zizou');
        $token = $this->memberToken();

        [$edit] = $this->request('PATCH', $this->iri($player), ['lastName' => 'Zidane'], $token);
        [$archive, $body] = $this->request('PATCH', $this->iri($player), ['archived' => true], $token);

        self::assertSame(200, $edit);
        self::assertSame(403, $archive);
        self::assertSame('Seul un administrateur peut archiver ou réactiver un joueur.', self::errorOf($body));
    }

    public function testAdminArchivesAndRestoresAPlayer(): void
    {
        $player = $this->createPlayer('zizou');
        $token = $this->adminToken();

        [, $archived] = $this->request('PATCH', $this->iri($player), ['archived' => true], $token);
        [, $restored] = $this->request('PATCH', $this->iri($player), ['archived' => false], $token);

        self::assertTrue($archived['archived']);
        self::assertFalse($restored['archived']);
    }

    public function testPlayerWithMatchesCannotBeDeleted(): void
    {
        $alice = $this->createPlayer('alice');
        $this->createMatch($this->createMode(), [$alice], [$this->createPlayer('bob')]);

        [$status, $body] = $this->request('DELETE', $this->iri($alice), null, $this->adminToken());

        self::assertSame(409, $status);
        self::assertStringContainsString('archivez-le', self::errorOf($body));
    }

    public function testPlayerWithoutMatchesCanBeDeleted(): void
    {
        $player = $this->createPlayer('zizou');

        [$status] = $this->request('DELETE', $this->iri($player), null, $this->adminToken());

        self::assertSame(204, $status);
        $this->em()->clear();
        self::assertNull($this->em()->find(Player::class, $player->getId()));
    }

    public function testItemExposesStatsPerMode(): void
    {
        $this->createDefaultRanks();
        $mode = $this->createMode('1v1');
        $alice = $this->createPlayer('alice');
        $this->createMatch($mode, [$alice], [$this->createPlayer('bob')]);

        [$status, $body] = $this->request('GET', $this->iri($alice));

        self::assertSame(200, $status);
        self::assertCount(1, $body['playerStats']);
        self::assertSame('1v1', $body['playerStats'][0]['mode']['name']);
        self::assertSame(10, $body['playerStats'][0]['currentPoints']);
        self::assertSame('Argent', $body['playerStats'][0]['rank']['name']);
    }

    public function testListDoesNotExposeStats(): void
    {
        $this->createPlayer('zizou');

        [, $body] = $this->request('GET', '/api/players');

        self::assertSame(1, $body['totalItems']);
        self::assertArrayNotHasKey('playerStats', $body['member'][0]);
    }
}
