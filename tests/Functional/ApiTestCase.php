<?php

namespace App\Tests\Functional;

use App\Entity\AccessCode;
use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use App\Entity\Player;
use App\Entity\PlayerStats;
use App\Entity\Rank;
use App\Entity\Tournament;
use App\Entity\User;
use App\Ranking\StatsUpdater;
use App\Security\AccessCodeHasher;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Base des tests fonctionnels : base SQLite recréée à chaque test, helpers de données et de requêtes HTTP.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const MEMBER_CODE = 'TEST-CODE';
    protected const ADMIN_USERNAME = 'admin';
    protected const ADMIN_PASSWORD = 'admin-password-123';

    /** PNG 1×1 valide (pas besoin de l'extension gd). */
    protected const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGD4DwABBAEAwS2OUAAAAABJRU5ErkJggg==';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $em = $this->em();
        $connection = $em->getConnection();
        $path = $connection->getParams()['path'] ?? null;
        $connection->close();
        if (\is_string($path) && is_file($path)) {
            unlink($path);
        }
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());

        (new Filesystem())->remove($this->uploadDir());
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function uploadDir(): string
    {
        return static::getContainer()->getParameter('app.upload_dir');
    }

    // ---------------------------------------------------------------- requêtes

    /**
     * @return array{0: int, 1: mixed} statut HTTP et corps JSON décodé
     */
    protected function request(string $method, string $uri, ?array $json = null, ?string $token = null, ?string $contentType = null): array
    {
        $server = ['HTTP_ACCEPT' => 'application/ld+json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        if (null !== $json) {
            $server['CONTENT_TYPE'] = $contentType ?? ('PATCH' === $method ? 'application/merge-patch+json' : 'application/ld+json');
        }

        $this->em()->clear();
        $this->client->request($method, $uri, [], [], $server, null === $json ? null : json_encode($json));
        $response = $this->client->getResponse();

        return [$response->getStatusCode(), json_decode((string) $response->getContent(), true)];
    }

    /** @return array{0: int, 1: mixed} */
    protected function upload(array $fields, ?string $token, ?string $content = null, string $mime = 'image/png', string $name = 'avatar.png'): array
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content ?? base64_decode(self::PNG_1X1));

        $server = ['HTTP_ACCEPT' => 'application/ld+json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }

        $this->em()->clear();
        $this->client->request('POST', '/api/files', $fields, ['file' => new UploadedFile($path, $name, $mime, null, true)], $server);
        $response = $this->client->getResponse();

        return [$response->getStatusCode(), json_decode((string) $response->getContent(), true)];
    }

    protected function memberToken(string $code = self::MEMBER_CODE): string
    {
        if (null === $this->em()->getRepository(AccessCode::class)->findOneBy(['label' => 'Tests'])) {
            $this->createAccessCode(self::MEMBER_CODE, 'Tests');
        }
        [$status, $body] = $this->request('POST', '/api/auth/code', ['code' => $code], null, 'application/json');
        self::assertSame(200, $status, 'Connexion membre impossible : '.json_encode($body));

        return $body['token'];
    }

    protected function adminToken(): string
    {
        if (null === $this->em()->getRepository(User::class)->findOneBy(['username' => self::ADMIN_USERNAME])) {
            $this->createAdmin();
        }
        [$status, $body] = $this->request('POST', '/api/auth/login', ['username' => self::ADMIN_USERNAME, 'password' => self::ADMIN_PASSWORD], null, 'application/json');
        self::assertSame(200, $status, 'Connexion admin impossible : '.json_encode($body));

        return $body['token'];
    }

    // ---------------------------------------------------------------- données

    protected function createAdmin(string $username = self::ADMIN_USERNAME, string $password = self::ADMIN_PASSWORD): User
    {
        $user = new User($username);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, $password));

        return $this->save($user);
    }

    protected function createAccessCode(string $plain, string $label = 'Code', bool $active = true, ?DateTime $expiresAt = null): AccessCode
    {
        $code = (new AccessCode())
            ->setLabel($label)
            ->setCodeHash(static::getContainer()->get(AccessCodeHasher::class)->hash($plain))
            ->setActive($active)
            ->setExpiresAt($expiresAt);

        return $this->save($code);
    }

    protected function createMode(string $name = '1v1', int $teamSize = 1, int $win = 10, int $lose = -5): GameMatchMode
    {
        return $this->save((new GameMatchMode())->setName($name)->setTeamPlayerNumber($teamSize)->setWinPoints($win)->setLosePoints($lose));
    }

    protected function createRank(string $name, int $min, int $max): Rank
    {
        return $this->save((new Rank())->setName($name)->setMinPoints($min)->setMaxPoints($max));
    }

    /** Bronze 0–9, Argent 10–19, Or 20+. */
    protected function createDefaultRanks(): void
    {
        $this->createRank('Bronze', 0, 9);
        $this->createRank('Argent', 10, 19);
        $this->createRank('Or', 20, 1000);
    }

    protected function createPlayer(string $nickname, bool $archived = false): Player
    {
        return $this->save((new Player())->setNickname($nickname)->setArchived($archived));
    }

    /**
     * Match enregistré directement en base (sans passer par l'API), stats recalculées.
     *
     * @param list<Player> $winners
     * @param list<Player> $losers
     */
    protected function createMatch(GameMatchMode $mode, array $winners, array $losers, ?DateTime $playedDate = null): GameMatch
    {
        $match = (new GameMatch())->setMode($mode)->setScoreWinners(10)->setScoreLosers(5)->setPlayedDate($playedDate ?? new DateTime());
        foreach ($winners as $player) {
            $match->addWinner($player);
        }
        foreach ($losers as $player) {
            $match->addLoser($player);
        }
        $this->save($match);
        static::getContainer()->get(StatsUpdater::class)->recomputeMode($mode);

        return $match;
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    protected function save(object $entity): object
    {
        $em = $this->em();
        $em->persist($entity);
        $em->flush();

        return $entity;
    }

    /** Stats d'un joueur dans un mode, relues en base (après d'éventuelles requêtes HTTP). */
    protected function statsOf(Player|string $player, GameMatchMode|string $mode): ?PlayerStats
    {
        $em = $this->em();
        $em->clear();

        return $em->getRepository(PlayerStats::class)->findOneBy([
            'player' => $player instanceof Player ? $player->getId() : $player,
            'mode' => $mode instanceof GameMatchMode ? $mode->getId() : $mode,
        ]);
    }

    protected function iri(object $entity): string
    {
        $resource = match (true) {
            $entity instanceof Player => 'players',
            $entity instanceof GameMatchMode => 'game_match_modes',
            $entity instanceof GameMatch => 'game_matches',
            $entity instanceof Rank => 'ranks',
            $entity instanceof AccessCode => 'access_codes',
            $entity instanceof Tournament => 'tournaments',
            default => throw new \LogicException('IRI inconnue pour '.$entity::class),
        };

        return '/api/'.$resource.'/'.$entity->getId();
    }

    /** Premier message de violation (422) ou détail d'erreur. */
    protected static function errorOf(mixed $body): string
    {
        return (string) ($body['violations'][0]['message'] ?? $body['detail'] ?? $body['message'] ?? '');
    }
}
