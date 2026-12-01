<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Routing\RouterInterface;

final class RoutesTest extends ApiTestCase
{
    /** @return iterable<string, array{0: string, 1: string}> */
    public static function malformedIdentifierProvider(): iterable
    {
        foreach (['players', 'game_match_modes', 'game_matches', 'ranks', 'files', 'regulations', 'rules', 'access_codes'] as $resource) {
            yield 'GET '.$resource => ['GET', '/api/'.$resource.'/not-a-uuid'];
        }
        yield 'GET leaderboard' => ['GET', '/api/game_match_modes/not-a-uuid/leaderboard'];
        yield 'PATCH players' => ['PATCH', '/api/players/not-a-uuid'];
        yield 'DELETE players' => ['DELETE', '/api/players/not-a-uuid'];
    }

    #[DataProvider('malformedIdentifierProvider')]
    public function testMalformedIdentifierIsNotFound(string $method, string $uri): void
    {
        [$status] = $this->request($method, $uri, 'PATCH' === $method ? ['firstName' => 'A'] : null, $this->adminToken());

        self::assertSame(404, $status);
    }

    public function testExpectedRoutesAreRegistered(): void
    {
        $routes = static::getContainer()->get(RouterInterface::class)->getRouteCollection();
        $paths = [];
        foreach ($routes as $route) {
            foreach ($route->getMethods() ?: ['ANY'] as $method) {
                $paths[] = $method.' '.str_replace('.{_format}', '', $route->getPath());
            }
        }

        foreach ([
            'POST /api/auth/login',
            'POST /api/auth/code',
            'GET /api/auth/me',
            'GET /api/game_match_modes/{id}/leaderboard',
            'GET /api/game_matches',
            'POST /api/game_matches',
            'PATCH /api/game_matches/{id}',
            'DELETE /api/game_matches/{id}',
            'GET /api/players/{id}',
            'POST /api/files',
            'GET /api/access_codes',
        ] as $expected) {
            self::assertContains($expected, $paths);
        }

        self::assertNotContains('PUT /api/game_matches/{id}', $paths, 'Pas de PUT : les mises à jour passent par PATCH.');
        self::assertNotContains('PATCH /api/files/{id}', $paths);
    }

    public function testRootRedirectsToDocumentation(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseRedirects('/api', 301);
    }

    public function testOpenApiDocumentationIsPublicAndDescribesAuth(): void
    {
        $this->client->request('GET', '/api/docs.jsonopenapi', server: ['HTTP_ACCEPT' => 'application/vnd.openapi+json']);

        self::assertResponseIsSuccessful();
        $doc = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertSame('Babyfoot API', $doc['info']['title']);
        self::assertArrayHasKey('/api/auth/login', $doc['paths']);
        self::assertArrayHasKey('JWT', $doc['components']['securitySchemes']);
    }

    public function testPatchRequiresMergePatchContentType(): void
    {
        $player = $this->createPlayer('alice');

        [$status] = $this->request('PATCH', $this->iri($player), ['firstName' => 'A'], $this->memberToken(), 'application/json');

        self::assertSame(415, $status);
    }

    public function testCorsPreflightAllowsAuthorizationHeader(): void
    {
        $this->client->request('OPTIONS', '/api/game_matches', server: [
            'HTTP_ORIGIN' => 'http://localhost:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ]);

        $headers = $this->client->getResponse()->headers;
        self::assertSame('http://localhost:5173', $headers->get('Access-Control-Allow-Origin'));
        self::assertStringContainsStringIgnoringCase('authorization', (string) $headers->get('Access-Control-Allow-Headers'));
    }

    public function testCorsRejectsUnknownOrigin(): void
    {
        $this->client->request('GET', '/api/ranks', server: ['HTTP_ORIGIN' => 'https://evil.example']);

        self::assertNull($this->client->getResponse()->headers->get('Access-Control-Allow-Origin'));
    }
}
