<?php

namespace App\Tests\Functional;

use App\Entity\AccessCode;
use App\Entity\GameMatchMode;
use App\Entity\Rank;
use App\Entity\User;
use App\Install\DefaultData;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SetupCommandTest extends ApiTestCase
{
    private function runSetup(array $options = []): CommandTester
    {
        $tester = new CommandTester((new Application(static::$kernel))->find('app:setup'));
        $tester->execute($options, ['interactive' => false]);

        return $tester;
    }

    public function testFreshInstallCreatesEverything(): void
    {
        $tester = $this->runSetup(['--admin' => 'chef', '--access-code' => 'PREMIER-CODE']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(2, $this->em()->getRepository(GameMatchMode::class)->count([]));
        self::assertSame(10, $this->em()->getRepository(Rank::class)->count([]));
        self::assertNotNull($this->em()->getRepository(User::class)->findOneBy(['username' => 'chef']));
        self::assertStringContainsString('PREMIER-CODE', $tester->getDisplay());

        preg_match('#Admin : chef / ([a-f0-9]{16})#', $tester->getDisplay(), $matches);
        self::assertNotEmpty($matches, 'Le mot de passe généré est affiché.');
        self::assertSame(200, $this->request('POST', '/api/auth/login', ['username' => 'chef', 'password' => $matches[1]], null, 'application/json')[0]);
        self::assertSame(200, $this->request('POST', '/api/auth/code', ['code' => 'PREMIER-CODE'], null, 'application/json')[0]);
    }

    public function testSetupIsIdempotent(): void
    {
        $this->runSetup(['--admin-password' => 'mot-de-passe-solide']);
        $second = $this->runSetup();

        self::assertSame(Command::SUCCESS, $second->getStatusCode());
        self::assertSame(2, $this->em()->getRepository(GameMatchMode::class)->count([]));
        self::assertSame(1, $this->em()->getRepository(User::class)->count([]));
        self::assertSame(1, $this->em()->getRepository(AccessCode::class)->count([]));
        self::assertStringNotContainsString('Admin :', $second->getDisplay());
    }

    public function testExistingDataIsKept(): void
    {
        $this->createMode('1v1', 1, 99, 0);

        $this->runSetup(['--admin-password' => 'mot-de-passe-solide']);

        $this->em()->clear();
        self::assertSame(99, $this->em()->getRepository(GameMatchMode::class)->findOneBy(['name' => '1v1'])->getWinPoints());
    }

    public function testShortAdminPasswordIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->runSetup(['--admin-password' => 'court']);
    }

    public function testInstallFileIsValid(): void
    {
        $defaults = static::getContainer()->get(DefaultData::class);
        $validator = static::getContainer()->get('validator');

        foreach ($defaults->modes() as $mode) {
            self::assertCount(0, $validator->validate($mode), (string) $mode->getName());
        }
        $previousMax = -1;
        foreach ($defaults->ranks() as $rank) {
            self::assertGreaterThan($previousMax, $rank->getMinPoints(), 'Rangs triés et sans chevauchement');
            $previousMax = $rank->getMaxPoints();
        }
    }
}
