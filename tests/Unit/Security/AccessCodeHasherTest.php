<?php

namespace App\Tests\Unit\Security;

use App\Security\AccessCodeHasher;
use LogicException;
use PHPUnit\Framework\TestCase;

final class AccessCodeHasherTest extends TestCase
{
    public function testHashIsDeterministicAndNormalized(): void
    {
        $hasher = new AccessCodeHasher('secret');

        self::assertSame($hasher->hash('ABCD-EFGH'), $hasher->hash(' abcd efgh '));
        self::assertSame(64, \strlen($hasher->hash('ABCDEFGH')));
        self::assertNotSame($hasher->hash('ABCDEFGH'), $hasher->hash('ABCDEFGI'));
    }

    public function testHashDependsOnSecret(): void
    {
        self::assertNotSame((new AccessCodeHasher('a'))->hash('CODE'), (new AccessCodeHasher('b'))->hash('CODE'));
    }

    public function testHashNeverContainsPlainCode(): void
    {
        self::assertStringNotContainsString('BABYFOOT', (new AccessCodeHasher('secret'))->hash('BABYFOOT'));
    }

    public function testEmptySecretIsRefused(): void
    {
        $this->expectException(LogicException::class);

        (new AccessCodeHasher(''))->hash('CODE');
    }

    public function testGeneratedCodeIsReadable(): void
    {
        $hasher = new AccessCodeHasher('secret');
        $codes = [];
        for ($i = 0; $i < 50; ++$i) {
            $code = $hasher->generate();
            self::assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $code);
            $codes[] = $code;
        }

        self::assertCount(50, array_unique($codes));
    }
}
