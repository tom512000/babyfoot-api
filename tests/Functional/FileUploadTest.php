<?php

namespace App\Tests\Functional;

use App\Entity\File;
use App\Entity\Player;

final class FileUploadTest extends ApiTestCase
{
    private function storedPath(string $filePath): string
    {
        return $this->uploadDir().'/'.basename($filePath);
    }

    public function testMemberUploadsAnAvatar(): void
    {
        $player = $this->createPlayer('alice');

        [$status, $body] = $this->upload(['player' => $this->iri($player), 'name' => 'Ma photo'], $this->memberToken());

        self::assertSame(201, $status);
        self::assertSame('Ma photo', $body['name']);
        self::assertMatchesRegularExpression('#^/uploads/files/[a-f0-9]{32}\.png$#', $body['filePath']);
        self::assertFileExists($this->storedPath($body['filePath']));

        [, $reloaded] = $this->request('GET', $this->iri($player));
        self::assertSame($body['filePath'], $reloaded['avatar']['filePath']);
    }

    public function testTargetCanBeAPlainUuid(): void
    {
        $player = $this->createPlayer('alice');

        [$status] = $this->upload(['player' => (string) $player->getId()], $this->memberToken());

        self::assertSame(201, $status);
    }

    public function testReplacingAnAvatarDeletesThePreviousOne(): void
    {
        $player = $this->createPlayer('alice');
        $token = $this->memberToken();

        [, $first] = $this->upload(['player' => $this->iri($player)], $token);
        [$status, $second] = $this->upload(['player' => $this->iri($player)], $token);

        self::assertSame(201, $status);
        self::assertFileDoesNotExist($this->storedPath($first['filePath']));
        self::assertFileExists($this->storedPath($second['filePath']));
        self::assertSame(1, $this->em()->getRepository(File::class)->count([]));
        $this->em()->clear();
        self::assertSame($second['id'], (string) $this->em()->find(Player::class, $player->getId())->getAvatar()->getId());
    }

    public function testDeletingAPlayerDeletesItsAvatar(): void
    {
        $player = $this->createPlayer('alice');
        [, $file] = $this->upload(['player' => $this->iri($player)], $this->memberToken());

        $this->request('DELETE', $this->iri($player), null, $this->adminToken());

        self::assertFileDoesNotExist($this->storedPath($file['filePath']));
        self::assertSame(0, $this->em()->getRepository(File::class)->count([]));
    }

    public function testAdminDeletesAFileWithoutDeletingItsOwner(): void
    {
        $player = $this->createPlayer('alice');
        [, $file] = $this->upload(['player' => $this->iri($player)], $this->memberToken());

        [$status] = $this->request('DELETE', $file['@id'], null, $this->adminToken());

        self::assertSame(204, $status);
        self::assertFileDoesNotExist($this->storedPath($file['filePath']));
        $this->em()->clear();
        $reloaded = $this->em()->find(Player::class, $player->getId());
        self::assertNotNull($reloaded);
        self::assertNull($reloaded->getAvatar());
    }

    public function testOnlyAdminChangesModeAndRankImages(): void
    {
        $mode = $this->createMode();
        $rank = $this->createRank('Bronze', 0, 10);

        self::assertSame(403, $this->upload(['mode' => $this->iri($mode)], $this->memberToken())[0]);
        self::assertSame(201, $this->upload(['mode' => $this->iri($mode)], $this->adminToken())[0]);
        self::assertSame(201, $this->upload(['rank' => $this->iri($rank)], $this->adminToken())[0]);

        [, $body] = $this->request('GET', $this->iri($mode));
        self::assertStringStartsWith('/uploads/files/', $body['image']['filePath']);
    }

    public function testFilesArePubliclyReadable(): void
    {
        [, $file] = $this->upload(['player' => $this->iri($this->createPlayer('alice'))], $this->memberToken());

        [$status, $body] = $this->request('GET', $file['@id']);

        self::assertSame(200, $status);
        self::assertSame($file['filePath'], $body['filePath']);
    }

    public function testAnonymousCannotUpload(): void
    {
        $player = $this->createPlayer('alice');

        [$status] = $this->upload(['player' => $this->iri($player)], null);

        self::assertSame(401, $status);
        self::assertSame(0, $this->em()->getRepository(File::class)->count([]));
    }

    public function testNonImageIsRejected(): void
    {
        $player = $this->createPlayer('alice');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        [$svgStatus, $body] = $this->upload(['player' => $this->iri($player)], $this->memberToken(), $svg, 'image/svg+xml', 'evil.svg');
        [$phpStatus] = $this->upload(['player' => $this->iri($player)], $this->memberToken(), '<?php echo 1;', 'image/png', 'shell.php');

        self::assertSame(422, $svgStatus);
        self::assertSame('Seules les images PNG, JPEG ou WebP sont acceptées.', self::errorOf($body));
        self::assertSame(422, $phpStatus);
        self::assertSame(0, $this->em()->getRepository(File::class)->count([]));
    }

    public function testTargetIsMandatoryAndUnique(): void
    {
        $token = $this->memberToken();
        $player = $this->createPlayer('alice');
        $mode = $this->createMode();

        self::assertSame(400, $this->upload([], $token)[0]);
        self::assertSame(400, $this->upload(['player' => $this->iri($player), 'mode' => $this->iri($mode)], $token)[0]);
    }

    public function testWrongTargetTypeOrUnknownTargetIs404(): void
    {
        $token = $this->memberToken();
        $mode = $this->createMode();

        self::assertSame(404, $this->upload(['player' => $this->iri($mode)], $token)[0]);
        self::assertSame(404, $this->upload(['player' => '00000000-0000-0000-0000-000000000000'], $token)[0]);
        self::assertSame(404, $this->upload(['player' => 'n-importe-quoi'], $token)[0]);
    }

    public function testMissingFileIs400(): void
    {
        $this->client->request('POST', '/api/files', ['player' => 'x'], [], ['HTTP_AUTHORIZATION' => 'Bearer '.$this->memberToken(), 'HTTP_ACCEPT' => 'application/ld+json']);

        self::assertResponseStatusCodeSame(400);
    }
}
