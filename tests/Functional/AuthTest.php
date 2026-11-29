<?php

namespace App\Tests\Functional;

use App\Entity\AccessCode;
use App\Entity\User;
use DateTime;
use PHPUnit\Framework\Attributes\DataProvider;

final class AuthTest extends ApiTestCase
{
    public function testMemberLoginWithValidCode(): void
    {
        $this->createAccessCode('BUREAU-2026', 'Bureau');

        [$status, $body] = $this->request('POST', '/api/auth/code', ['code' => 'BUREAU-2026'], null, 'application/json');

        self::assertSame(200, $status);
        self::assertNotEmpty($body['token']);
        self::assertSame(['ROLE_MEMBER'], $body['roles']);
        self::assertNotNull($body['expiresAt']);
    }

    public function testCodeIsCaseSpaceAndDashInsensitive(): void
    {
        $this->createAccessCode('BUREAU2026');

        [$status] = $this->request('POST', '/api/auth/code', ['code' => ' bureau-2026 '], null, 'application/json');

        self::assertSame(200, $status);
    }

    public function testLoginRecordsLastUse(): void
    {
        $code = $this->createAccessCode('BUREAU2026');
        self::assertNull($code->getLastUsedAt());

        $this->request('POST', '/api/auth/code', ['code' => 'BUREAU2026'], null, 'application/json');

        $this->em()->clear();
        self::assertNotNull($this->em()->find(AccessCode::class, $code->getId())->getLastUsedAt());
    }

    /** @return iterable<string, array{0: ?string, 1: int}> */
    public static function invalidCodeProvider(): iterable
    {
        yield 'code inconnu' => ['NOPE-NOPE', 401];
        yield 'code vide' => ['', 400];
        yield 'champ absent' => [null, 400];
    }

    #[DataProvider('invalidCodeProvider')]
    public function testInvalidCodeIsRejected(?string $code, int $expected): void
    {
        $this->createAccessCode('BUREAU2026');

        [$status] = $this->request('POST', '/api/auth/code', null === $code ? [] : ['code' => $code], null, 'application/json');

        self::assertSame($expected, $status);
    }

    public function testInactiveCodeIsRejected(): void
    {
        $this->createAccessCode('BUREAU2026', active: false);

        [$status] = $this->request('POST', '/api/auth/code', ['code' => 'BUREAU2026'], null, 'application/json');

        self::assertSame(401, $status);
    }

    public function testExpiredCodeIsRejected(): void
    {
        $this->createAccessCode('BUREAU2026', expiresAt: new DateTime('-1 day'));

        [$status] = $this->request('POST', '/api/auth/code', ['code' => 'BUREAU2026'], null, 'application/json');

        self::assertSame(401, $status);
    }

    public function testTokenDoesNotOutliveCodeExpiry(): void
    {
        $expiresAt = new DateTime('+2 hours');
        $this->createAccessCode('BUREAU2026', expiresAt: $expiresAt);

        [, $body] = $this->request('POST', '/api/auth/code', ['code' => 'BUREAU2026'], null, 'application/json');

        self::assertSame($expiresAt->getTimestamp(), (new DateTime($body['expiresAt']))->getTimestamp());
    }

    public function testCodeLoginIsRateLimited(): void
    {
        $this->client->disableReboot(); // garde le même stockage du rate limiter entre les requêtes
        $this->createAccessCode('BUREAU2026');

        $statuses = [];
        for ($i = 0; $i < 11; ++$i) {
            [$statuses[]] = $this->request('POST', '/api/auth/code', ['code' => 'WRONG'.$i], null, 'application/json');
        }
        [$statusWithGoodCode] = $this->request('POST', '/api/auth/code', ['code' => 'BUREAU2026'], null, 'application/json');

        self::assertSame(array_fill(0, 10, 401), \array_slice($statuses, 0, 10));
        self::assertSame(429, $statuses[10]);
        self::assertSame(429, $statusWithGoodCode, 'Même un bon code est bloqué tant que la limite est atteinte.');
        self::assertTrue($this->client->getResponse()->headers->has('Retry-After'));
    }

    public function testAdminLogin(): void
    {
        $this->createAdmin();

        [$status, $body] = $this->request('POST', '/api/auth/login', ['username' => self::ADMIN_USERNAME, 'password' => self::ADMIN_PASSWORD], null, 'application/json');

        self::assertSame(200, $status);
        self::assertNotEmpty($body['token']);
    }

    public function testAdminLoginWithWrongPassword(): void
    {
        $this->createAdmin();

        [$status] = $this->request('POST', '/api/auth/login', ['username' => self::ADMIN_USERNAME, 'password' => 'mauvais'], null, 'application/json');

        self::assertSame(401, $status);
    }

    public function testMeAsMember(): void
    {
        [$status, $body] = $this->request('GET', '/api/auth/me', null, $this->memberToken());

        self::assertSame(200, $status);
        self::assertSame('Code « Tests »', $body['name']);
        self::assertSame(['ROLE_MEMBER'], $body['roles']);
        self::assertFalse($body['isAdmin']);
    }

    public function testMeAsAdmin(): void
    {
        [$status, $body] = $this->request('GET', '/api/auth/me', null, $this->adminToken());

        self::assertSame(200, $status);
        self::assertSame(self::ADMIN_USERNAME, $body['name']);
        self::assertContains('ROLE_ADMIN', $body['roles']);
        self::assertTrue($body['isAdmin']);
    }

    public function testMeRequiresAuthentication(): void
    {
        [$status] = $this->request('GET', '/api/auth/me');

        self::assertSame(401, $status);
    }

    public function testInvalidTokenIsRejected(): void
    {
        [$status] = $this->request('GET', '/api/auth/me', null, 'pas.un.jeton');

        self::assertSame(401, $status);
    }

    public function testDeactivatingCodeRevokesItsTokens(): void
    {
        $token = $this->memberToken();
        $code = $this->em()->getRepository(AccessCode::class)->findOneBy(['label' => 'Tests']);
        $code->setActive(false);
        $this->em()->flush();

        [$status] = $this->request('GET', '/api/auth/me', null, $token);

        self::assertSame(401, $status);
    }

    public function testDeletingCodeRevokesItsTokens(): void
    {
        $token = $this->memberToken();
        $em = $this->em();
        $em->remove($em->getRepository(AccessCode::class)->findOneBy(['label' => 'Tests']));
        $em->flush();

        [$status] = $this->request('GET', '/api/auth/me', null, $token);

        self::assertSame(401, $status);
    }

    public function testDeletingAdminRevokesItsTokens(): void
    {
        $token = $this->adminToken();
        $em = $this->em();
        $em->remove($em->getRepository(User::class)->findOneBy(['username' => self::ADMIN_USERNAME]));
        $em->flush();

        [$status] = $this->request('GET', '/api/auth/me', null, $token);

        self::assertSame(401, $status);
    }
}
