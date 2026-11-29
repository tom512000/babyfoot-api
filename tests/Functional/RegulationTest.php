<?php

namespace App\Tests\Functional;

use App\Entity\GameMatch;

final class RegulationTest extends ApiTestCase
{
    public function testAdminBuildsARegulationFromRules(): void
    {
        $admin = $this->adminToken();
        [$ruleStatus, $rule] = $this->request('POST', '/api/rules', ['name' => 'Pissette', 'description' => 'Tir depuis la ligne de demis', 'isAllowed' => true], $admin);

        [$status, $regulation] = $this->request('POST', '/api/regulations', ['name' => 'Officiel', 'rules' => [$rule['@id']]], $admin);

        self::assertSame(201, $ruleStatus);
        self::assertTrue($rule['isAllowed']);
        self::assertSame(201, $status);
        self::assertSame('Pissette', $regulation['rules'][0]['name']);
        self::assertTrue($regulation['rules'][0]['isAllowed']);
    }

    public function testRegulationAndRuleValidation(): void
    {
        $admin = $this->adminToken();

        self::assertSame(422, $this->request('POST', '/api/rules', ['name' => ''], $admin)[0]);
        self::assertSame(422, $this->request('POST', '/api/regulations', ['name' => ''], $admin)[0]);
    }

    public function testDeletingARegulationKeepsItsMatches(): void
    {
        $admin = $this->adminToken();
        [, $regulation] = $this->request('POST', '/api/regulations', ['name' => 'Officiel'], $admin);
        $mode = $this->createMode();
        $match = $this->createMatch($mode, [$this->createPlayer('alice')], [$this->createPlayer('bob')]);
        $this->em()->getConnection()->executeStatement('UPDATE game_matches SET regulation_id = ?', [$regulation['id']]);

        [$status] = $this->request('DELETE', $regulation['@id'], null, $admin);

        self::assertSame(204, $status);
        $this->em()->clear();
        $reloaded = $this->em()->find(GameMatch::class, $match->getId());
        self::assertNotNull($reloaded);
        self::assertNull($reloaded->getRegulation());
    }

    public function testDeletingARuleRemovesItFromRegulations(): void
    {
        $admin = $this->adminToken();
        [, $rule] = $this->request('POST', '/api/rules', ['name' => 'Gamelle'], $admin);
        [, $regulation] = $this->request('POST', '/api/regulations', ['name' => 'Officiel', 'rules' => [$rule['@id']]], $admin);

        [$status] = $this->request('DELETE', $rule['@id'], null, $admin);
        [, $reloaded] = $this->request('GET', $regulation['@id']);

        self::assertSame(204, $status);
        self::assertSame([], $reloaded['rules']);
    }
}
