<?php

namespace App\Tests\Unit\Entity;

use App\Entity\AccessCode;
use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use App\Entity\Player;
use App\Entity\PlayerStats;
use App\Entity\Rank;
use App\Entity\User;
use DateTime;
use PHPUnit\Framework\TestCase;

final class EntityTest extends TestCase
{
    public function testModeTotalPlayersFollowsTeamSize(): void
    {
        $mode = (new GameMatchMode())->setTeamPlayerNumber(2);

        self::assertSame(4, $mode->getTotalPlayerNumber());
    }

    public function testAccessCodeUsability(): void
    {
        $now = new DateTime();
        $code = new AccessCode();

        self::assertTrue($code->isUsable($now));
        self::assertFalse((clone $code)->setActive(false)->isUsable($now));
        self::assertFalse((clone $code)->setExpiresAt(new DateTime('-1 minute'))->isUsable($now));
        self::assertTrue((clone $code)->setExpiresAt(new DateTime('+1 minute'))->isUsable($now));
    }

    public function testAdminAlwaysHasAdminRole(): void
    {
        $user = (new User('admin'))->setRoles([]);

        self::assertSame(['ROLE_ADMIN'], $user->getRoles());
        self::assertSame('admin', $user->getUserIdentifier());
    }

    public function testPlayerDisplayName(): void
    {
        self::assertSame('zizou', (new Player())->setNickname('  zizou ')->displayName());
        self::assertSame('Zinedine Zidane', (new Player())->setFirstName('Zinedine')->setLastName('Zidane')->displayName());
    }

    public function testMatchTeamsIgnoreDuplicates(): void
    {
        $player = new Player();
        $match = (new GameMatch())->addWinner($player)->addWinner($player)->addLoser($player);

        self::assertCount(1, $match->getWinners());
        $match->removeWinner($player)->removeLoser($player);
        self::assertCount(0, $match->getWinners());
        self::assertCount(0, $match->getLosers());
    }

    public function testMatchDefaultsToNow(): void
    {
        $match = new GameMatch();

        self::assertEqualsWithDelta(time(), $match->getPlayedDate()->getTimestamp(), 5);
        self::assertSame('x', (new GameMatch())->setCreatedBy(str_repeat('x', 1))->getCreatedBy());
        self::assertSame(100, mb_strlen((new GameMatch())->setCreatedBy(str_repeat('é', 150))->getCreatedBy()));
    }

    public function testPlayerStatsUpdate(): void
    {
        $stats = new PlayerStats(new Player(), new GameMatchMode());
        $rank = new Rank();

        self::assertNull($stats->getEditedDate());
        $stats->update(30, 0, 40, 4, 2, $rank);

        self::assertSame(30, $stats->getCurrentPoints());
        self::assertSame(40, $stats->getMaxPoints());
        self::assertSame(6, $stats->getMatches());
        self::assertSame($rank, $stats->getRank());
        self::assertNotNull($stats->getEditedDate());
    }
}
