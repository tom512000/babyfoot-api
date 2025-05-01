<?php

namespace App\DataFixtures;

use App\Entity\AccessCode;
use App\Entity\File;
use App\Entity\Player;
use App\Entity\Rank;
use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use App\Entity\PlayerStats;
use App\Entity\Regulation;
use App\Entity\Rule;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // 1. AccessCode
        $code = new AccessCode();
        $code->setCode('SECRET-CODE-123');
        $code->setActive(true);
        $manager->persist($code);

        // 2. File
        $fileAvatar = new File();
        $fileAvatar->setName('avatar-placeholder.png');
        $fileAvatar->setFilePath('/uploads/avatars/avatar-placeholder.png');
        $manager->persist($fileAvatar);

        // 3. MatchModes (1v1 et 2v2)
        $modes = [];
        foreach ([
            ['name' => '1v1', 'total' => 2, 'team' => 1, 'win' => 10, 'lose' => -5],
            ['name' => '2v2', 'total' => 4, 'team' => 2, 'win' => 10, 'lose' => -5],
        ] as $data) {
            $mode = new GameMatchMode();
            $mode->setName($data['name']);
            $mode->setDescription("Mode {$data['name']}");
            $mode->setTotalPlayerNumber($data['total']);
            $mode->setTeamPlayerNumber($data['team']);
            $mode->setWinPoints($data['win']);
            $mode->setLosePoints($data['lose']);
            $mode->setImage($fileAvatar);
            $manager->persist($mode);
            $modes[$data['name']] = $mode;
        }

        // 4. Ranks
        $rankNames = [
            ['Balle de bronze', 0, 99],
            ['2 balles de bronze', 100, 199],
            ['3 balles de bronze', 200, 299],
            ['Balle d\'argent', 300, 399],
            ['2 balles d\'argent', 400, 499],
            ['3 balles d\'argent', 500, 599],
            ['Balle d\'or', 600, 699],
            ['2 balles d\'or', 700, 799],
            ['3 balles d\'or', 800, 899],
            ['Balle de diamant',900, PHP_INT_MAX],
        ];
        $ranks = [];
        foreach ($rankNames as [$name, $min, $max]) {
            $r = new Rank();
            $r->setName($name);
            $r->setDescription("Rang {$name}");
            $r->setMinPoints($min);
            $r->setMaxPoints($max);
            $r->setImage($fileAvatar);
            $manager->persist($r);
            $ranks[] = $r;
        }

        // 5. Regulation + Rules
        $regulation = new Regulation();
        $regulation->setName('Règles standard');
        $regulation->setDescription('Règles officielles internes');
        for ($i = 0; $i < 5; $i++) {
            $rule = new Rule();
            $rule->setName("Règle #{$i}");
            $rule->setDescription($faker->sentence());
            $regulation->addRule($rule);
            $manager->persist($rule);
        }
        $manager->persist($regulation);

        // 6. Players
        $players = [];
        for ($i = 0; $i < 10; $i++) {
            $user = new Player();
            $user->setFirstName($faker->firstName());
            $user->setLastName($faker->lastName());
            $user->setNickname(strtolower($faker->userName()));
            $user->setAvatar($fileAvatar);
            $manager->persist($user);
            $players[] = $user;

            // Stats
            foreach ($modes as $mode) {
                $stats = new PlayerStats();
                $stats->setPlayer($user);
                $stats->setMode($mode);
                $initial = $faker->numberBetween(0, 500);
                $stats->setCurrentPoints($initial);
                // Rank
                foreach ($ranks as $r) {
                    if ($initial >= $r->getMinPoints() && $initial <= $r->getMaxPoints()) {
                        $stats->setRank($r);
                        break;
                    }
                }
                $manager->persist($stats);
            }
        }

        // 7. GameMatches
        for ($i = 0; $i < 20; $i++) {
            $modeKey = array_rand($modes);
            $mode = $modes[$modeKey];
            $match = new GameMatch();
            $match->setMode($mode);
            $match->setRegulation($regulation);
            $match->setPlayedDate($faker->dateTimeBetween('-1 month', 'now'));

            $selection = $faker->randomElements($players, $mode->getTotalPlayerNumber());
            $teamSize = $mode->getTeamPlayerNumber();
            $winners = array_slice($selection, 0, $teamSize);
            $losers  = array_slice($selection, $teamSize, $teamSize);

            foreach ($winners as $p) {
                $match->addWinner($p);
            }
            foreach ($losers as $p) {
                $match->addLoser($p);
            }

            // Scores aléatoires
            $match->setScoreWinners($faker->numberBetween($teamSize, 10));
            $match->setScoreLosers($faker->numberBetween(0, $match->getScoreWinners() - 1));

            $manager->persist($match);
        }

        // 8. Flush final
        $manager->flush();
    }
}
