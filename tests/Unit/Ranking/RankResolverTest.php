<?php

namespace App\Tests\Unit\Ranking;

use App\Entity\Rank;
use App\Ranking\RankResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RankResolverTest extends TestCase
{
    private static function rank(string $name, int $min, int $max): Rank
    {
        return (new Rank())->setName($name)->setMinPoints($min)->setMaxPoints($max);
    }

    /** @return iterable<string, array{int, string}> */
    public static function pointsProvider(): iterable
    {
        yield 'zéro' => [0, 'Bronze'];
        yield 'borne haute bronze' => [99, 'Bronze'];
        yield 'borne basse argent' => [100, 'Argent'];
        yield 'dans un trou entre deux paliers' => [250, 'Argent'];
        yield 'au-delà du dernier palier' => [99999, 'Or'];
    }

    #[DataProvider('pointsProvider')]
    public function testResolve(int $points, string $expected): void
    {
        $resolver = new RankResolver([
            self::rank('Or', 300, 999),
            self::rank('Bronze', 0, 99),
            self::rank('Argent', 100, 199),
        ]);

        self::assertSame($expected, $resolver->resolve($points)?->getName());
    }

    public function testBelowEveryRankGetsTheLowest(): void
    {
        $resolver = new RankResolver([self::rank('Argent', 100, 199), self::rank('Or', 200, 999)]);

        self::assertSame('Argent', $resolver->resolve(10)?->getName());
    }

    public function testNoRankGivesNull(): void
    {
        self::assertNull((new RankResolver([]))->resolve(50));
    }
}
