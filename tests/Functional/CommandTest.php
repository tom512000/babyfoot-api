<?php

namespace App\Tests\Functional;

use App\Entity\AccessCode;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class CommandTest extends ApiTestCase
{
    private function command(string $name): CommandTester
    {
        return new CommandTester((new Application(static::$kernel))->find($name));
    }

    public function testCreateAdmin(): void
    {
        $tester = $this->command('app:admin:create');

        self::assertSame(Command::SUCCESS, $tester->execute(['username' => 'chef', '--password' => 'un-mot-de-passe-long']));
        self::assertNotNull($this->em()->getRepository(User::class)->findOneBy(['username' => 'chef']));

        [$status] = $this->request('POST', '/api/auth/login', ['username' => 'chef', 'password' => 'un-mot-de-passe-long'], null, 'application/json');
        self::assertSame(200, $status);
    }

    public function testCreateAdminRejectsShortPasswordAndDuplicates(): void
    {
        $tester = $this->command('app:admin:create');

        self::assertSame(Command::FAILURE, $tester->execute(['username' => 'chef', '--password' => 'court']));
        $tester->execute(['username' => 'chef', '--password' => 'un-mot-de-passe-long']);
        self::assertSame(Command::FAILURE, $tester->execute(['username' => 'chef', '--password' => 'un-autre-mot-de-passe']));
        self::assertSame(Command::SUCCESS, $tester->execute(['username' => 'chef', '--password' => 'un-autre-mot-de-passe', '--reset' => true]));

        [$status] = $this->request('POST', '/api/auth/login', ['username' => 'chef', 'password' => 'un-autre-mot-de-passe'], null, 'application/json');
        self::assertSame(200, $status);
    }

    public function testCreateAccessCode(): void
    {
        $tester = $this->command('app:access-code:create');

        self::assertSame(Command::SUCCESS, $tester->execute(['label' => 'Bureau', '--code' => 'BUREAU-2026', '--expires' => '+1 month']));
        self::assertStringContainsString('BUREAU-2026', $tester->getDisplay());
        self::assertNotNull($this->em()->getRepository(AccessCode::class)->findOneBy(['label' => 'Bureau'])->getExpiresAt());
        self::assertSame(Command::FAILURE, $tester->execute(['label' => 'Doublon', '--code' => 'bureau2026']));
        self::assertSame(Command::FAILURE, $tester->execute(['label' => 'Court', '--code' => 'abc']));
        self::assertSame(Command::FAILURE, $tester->execute(['label' => 'Date', '--expires' => 'jamais']));

        [$status] = $this->request('POST', '/api/auth/code', ['code' => 'BUREAU-2026'], null, 'application/json');
        self::assertSame(200, $status);
    }

    public function testGeneratedAccessCodeIsDisplayed(): void
    {
        $tester = $this->command('app:access-code:create');

        $tester->execute(['label' => 'Tablette']);

        self::assertMatchesRegularExpression('/[A-Z0-9]{4}-[A-Z0-9]{4}/', $tester->getDisplay());
    }

    public function testRecomputeStats(): void
    {
        $mode = $this->createMode('1v1', 1, 10, -5);
        $alice = $this->createPlayer('alice');
        $this->createMatch($mode, [$alice], [$this->createPlayer('bob')]);
        $this->em()->getConnection()->executeStatement('UPDATE player_stats SET current_points = 999');
        $this->em()->clear();

        self::assertSame(Command::SUCCESS, $this->command('app:stats:recompute')->execute([]));
        self::assertSame(10, $this->statsOf($alice, $mode)->getCurrentPoints());
    }
}
