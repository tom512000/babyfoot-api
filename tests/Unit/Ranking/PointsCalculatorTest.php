<?php

namespace App\Tests\Unit\Ranking;

use App\Ranking\PointsCalculator;
use PHPUnit\Framework\TestCase;

final class PointsCalculatorTest extends TestCase
{
    private PointsCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new PointsCalculator();
    }

    public function testNoMatchGivesNoStanding(): void
    {
        self::assertSame([], $this->calculator->compute([], 10, -5));
    }

    public function testWinAndLossApplyModePoints(): void
    {
        $standings = $this->calculator->compute([
            ['winners' => ['a'], 'losers' => ['b']],
            ['winners' => ['a'], 'losers' => ['b']],
            ['winners' => ['b'], 'losers' => ['a']],
        ], 10, -5);

        self::assertSame(15, $standings['a']->points);
        self::assertSame(2, $standings['a']->wins);
        self::assertSame(1, $standings['a']->losses);
        self::assertSame(10, $standings['b']->points);
        self::assertSame(1, $standings['b']->wins);
        self::assertSame(2, $standings['b']->losses);
    }

    public function testPointsNeverGoBelowZero(): void
    {
        $standings = $this->calculator->compute([
            ['winners' => ['a'], 'losers' => ['b']],
            ['winners' => ['a'], 'losers' => ['b']],
            ['winners' => ['b'], 'losers' => ['a']],
        ], 10, -5);

        self::assertSame(10, $standings['b']->points, '0 → 0 → 0 → 10');
    }

    public function testMinAndMaxTrackTheTrajectoryAfterEachMatch(): void
    {
        $standings = $this->calculator->compute([
            ['winners' => ['a'], 'losers' => ['b']],
            ['winners' => ['a'], 'losers' => ['b']],
            ['winners' => ['b'], 'losers' => ['a']],
            ['winners' => ['b'], 'losers' => ['a']],
        ], 10, -5);

        self::assertSame(10, $standings['a']->points);
        self::assertSame(10, $standings['a']->minPoints);
        self::assertSame(20, $standings['a']->maxPoints);
        self::assertSame(0, $standings['b']->minPoints);
        self::assertSame(20, $standings['b']->maxPoints);
    }

    public function testTeamMatchAppliesPointsToEveryMember(): void
    {
        $standings = $this->calculator->compute([
            ['winners' => ['a', 'b'], 'losers' => ['c', 'd']],
        ], 12, -4);

        self::assertSame(12, $standings['a']->points);
        self::assertSame(12, $standings['b']->points);
        self::assertSame(0, $standings['c']->points);
        self::assertSame(1, $standings['d']->losses);
    }

    public function testPositiveLosePointsAreAllowed(): void
    {
        $standings = $this->calculator->compute([['winners' => ['a'], 'losers' => ['b']]], 3, 1);

        self::assertSame(1, $standings['b']->points);
    }

    public function testOrderMatters(): void
    {
        $lossFirst = $this->calculator->compute([
            ['winners' => ['b'], 'losers' => ['a']],
            ['winners' => ['a'], 'losers' => ['b']],
        ], 10, -5);
        $winFirst = $this->calculator->compute([
            ['winners' => ['a'], 'losers' => ['b']],
            ['winners' => ['b'], 'losers' => ['a']],
        ], 10, -5);

        self::assertSame(10, $lossFirst['a']->points);
        self::assertSame(5, $winFirst['a']->points);
    }
}
