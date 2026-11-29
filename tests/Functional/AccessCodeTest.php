<?php

namespace App\Tests\Functional;

use App\Entity\AccessCode;

final class AccessCodeTest extends ApiTestCase
{
    public function testAdminCreatesAGeneratedCodeShownOnlyOnce(): void
    {
        $admin = $this->adminToken();

        [$status, $created] = $this->request('POST', '/api/access_codes', ['label' => 'Tablette'], $admin);
        [, $read] = $this->request('GET', '/api/access_codes/'.$created['id'], null, $admin);

        self::assertSame(201, $status);
        self::assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $created['code']);
        self::assertArrayNotHasKey('code', $read);
        self::assertArrayNotHasKey('codeHash', $read);
        self::assertSame('Tablette', $read['label']);
        self::assertTrue($read['active']);
    }

    public function testGeneratedCodeWorks(): void
    {
        [, $created] = $this->request('POST', '/api/access_codes', ['label' => 'Tablette'], $this->adminToken());

        [$status] = $this->request('POST', '/api/auth/code', ['code' => $created['code']], null, 'application/json');

        self::assertSame(200, $status);
    }

    public function testCodeIsNeverStoredInPlainText(): void
    {
        $this->request('POST', '/api/access_codes', ['label' => 'Bureau', 'code' => 'MON-CODE-SECRET'], $this->adminToken());

        $code = $this->em()->getRepository(AccessCode::class)->findOneBy(['label' => 'Bureau']);
        self::assertSame(64, \strlen($code->getCodeHash()));
        self::assertStringNotContainsStringIgnoringCase('SECRET', $code->getCodeHash());
    }

    public function testCustomCodeValidation(): void
    {
        $admin = $this->adminToken();
        $this->request('POST', '/api/access_codes', ['label' => 'A', 'code' => 'BUREAU-2026'], $admin);

        [$tooShort] = $this->request('POST', '/api/access_codes', ['label' => 'B', 'code' => 'abc'], $admin);
        [$badChars] = $this->request('POST', '/api/access_codes', ['label' => 'C', 'code' => 'café!!'], $admin);
        [$duplicate, $body] = $this->request('POST', '/api/access_codes', ['label' => 'D', 'code' => 'bureau 2026'], $admin);
        [$noLabel] = $this->request('POST', '/api/access_codes', ['code' => 'AUTRE-CODE'], $admin);

        self::assertSame(422, $tooShort);
        self::assertSame(422, $badChars);
        self::assertSame(422, $duplicate);
        self::assertSame('Ce code est déjà utilisé.', self::errorOf($body));
        self::assertSame(422, $noLabel);
    }

    public function testAdminRotatesACode(): void
    {
        $admin = $this->adminToken();
        [, $created] = $this->request('POST', '/api/access_codes', ['label' => 'Bureau', 'code' => 'ANCIEN-CODE'], $admin);

        [$status] = $this->request('PATCH', '/api/access_codes/'.$created['id'], ['code' => 'NOUVEAU-CODE'], $admin);

        self::assertSame(200, $status);
        self::assertSame(401, $this->request('POST', '/api/auth/code', ['code' => 'ANCIEN-CODE'], null, 'application/json')[0]);
        self::assertSame(200, $this->request('POST', '/api/auth/code', ['code' => 'NOUVEAU-CODE'], null, 'application/json')[0]);
    }

    public function testAdminSetsExpirationAndDeactivates(): void
    {
        $admin = $this->adminToken();
        [, $created] = $this->request('POST', '/api/access_codes', ['label' => 'Invité', 'code' => 'INVITE-2026', 'expiresAt' => '2020-01-01T00:00:00+00:00'], $admin);

        self::assertSame(401, $this->request('POST', '/api/auth/code', ['code' => 'INVITE-2026'], null, 'application/json')[0]);

        $this->request('PATCH', '/api/access_codes/'.$created['id'], ['expiresAt' => null, 'active' => false], $admin);
        self::assertSame(401, $this->request('POST', '/api/auth/code', ['code' => 'INVITE-2026'], null, 'application/json')[0]);

        $this->request('PATCH', '/api/access_codes/'.$created['id'], ['active' => true], $admin);
        self::assertSame(200, $this->request('POST', '/api/auth/code', ['code' => 'INVITE-2026'], null, 'application/json')[0]);
    }

    public function testAdminDeletesACode(): void
    {
        $admin = $this->adminToken();
        [, $created] = $this->request('POST', '/api/access_codes', ['label' => 'Temp'], $admin);

        [$status] = $this->request('DELETE', '/api/access_codes/'.$created['id'], null, $admin);

        self::assertSame(204, $status);
        self::assertSame(404, $this->request('GET', '/api/access_codes/'.$created['id'], null, $admin)[0]);
    }
}
