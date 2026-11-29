<?php

namespace App\DataFixtures;

use App\Entity\AccessCode;
use App\Entity\GameMatch;
use App\Entity\Player;
use App\Entity\Regulation;
use App\Entity\Rule;
use App\Entity\User;
use App\Install\DefaultData;
use App\Ranking\StatsUpdater;
use App\Security\AccessCodeHasher;
use DateTime;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public const ADMIN_USERNAME = 'admin';
    public const ADMIN_PASSWORD = 'admin-babyfoot';
    public const ACCESS_CODE = 'BABYFOOT';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AccessCodeHasher $codeHasher,
        private readonly DefaultData $defaults,
        private readonly StatsUpdater $stats,
    ) {
    }

    /**
     * Démo : admin « admin / admin-babyfoot », code « BABYFOOT », 10 joueurs, 60 matchs.
     *
     * @param ObjectManager $manager gestionnaire d'entités
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $faker->seed(2026);

        $admin = new User(self::ADMIN_USERNAME);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, self::ADMIN_PASSWORD));
        $manager->persist($admin);
        $manager->persist((new AccessCode())->setLabel('Code de démo')->setCodeHash($this->codeHasher->hash(self::ACCESS_CODE)));

        $modes = $this->defaults->modes();
        foreach ([...$modes, ...$this->defaults->ranks()] as $entity) {
            $manager->persist($entity);
        }

        $regulation = (new Regulation())->setName('Règles standard')->setDescription('Règles officielles internes');
        foreach (['Pissette autorisée', 'Demi interdit', 'Gamelle = -1 but', 'Roulette interdite', 'Engagement au centre'] as $i => $ruleName) {
            $rule = (new Rule())->setName($ruleName)->setDescription($faker->sentence())->setAllowed(0 === $i % 2);
            $manager->persist($rule);
            $regulation->addRule($rule);
        }
        $manager->persist($regulation);

        $players = [];
        for ($i = 0; $i < 10; ++$i) {
            $player = (new Player())
                ->setFirstName($faker->firstName())
                ->setLastName($faker->lastName())
                ->setNickname(strtolower($faker->unique()->userName()));
            $manager->persist($player);
            $players[] = $player;
        }

        for ($i = 0; $i < 60; ++$i) {
            $mode = $modes[$i % \count($modes)];
            $teamSize = $mode->getTeamPlayerNumber();
            $selection = $faker->randomElements($players, $teamSize * 2);

            $match = (new GameMatch())
                ->setMode($mode)
                ->setRegulation($regulation)
                ->setPlayedDate(DateTime::createFromInterface($faker->dateTimeBetween('-2 months', 'now')))
                ->setScoreWinners(10)
                ->setScoreLosers($faker->numberBetween(0, 9))
                ->setCreatedBy('Fixtures');
            foreach (\array_slice($selection, 0, $teamSize) as $player) {
                $match->addWinner($player);
            }
            foreach (\array_slice($selection, $teamSize) as $player) {
                $match->addLoser($player);
            }
            $manager->persist($match);
        }

        $manager->flush();
        $this->stats->recomputeAll();
    }
}
