<?php

namespace App\Install;

use App\Entity\GameMatchMode;
use App\Entity\Rank;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

final class DefaultData
{
    public function __construct(
        #[Autowire('%app.install_file%')] private readonly string $file,
    ) {
    }

    /**
     * Modes de jeu de config/install.yaml.
     *
     * @return list<GameMatchMode>
     */
    public function modes(): array
    {
        return array_map(
            static fn (array $mode) => (new GameMatchMode())
                ->setName((string) $mode['name'])
                ->setDescription(isset($mode['description']) ? (string) $mode['description'] : null)
                ->setTeamPlayerNumber((int) $mode['team_players'])
                ->setWinPoints((int) $mode['win_points'])
                ->setLosePoints((int) $mode['lose_points']),
            $this->section('modes', ['name', 'team_players', 'win_points', 'lose_points']),
        );
    }

    /**
     * Rangs de config/install.yaml.
     *
     * @return list<Rank>
     */
    public function ranks(): array
    {
        return array_map(
            static fn (array $rank) => (new Rank())
                ->setName((string) $rank['name'])
                ->setMinPoints((int) $rank['min'])
                ->setMaxPoints((int) $rank['max']),
            $this->section('ranks', ['name', 'min', 'max']),
        );
    }

    /**
     * Lit une section du fichier et vérifie les champs obligatoires.
     *
     * @param string $key section
     * @param list<string> $required champs obligatoires
     * @return list<array<string, mixed>>
     */
    private function section(string $key, array $required): array
    {
        $entries = Yaml::parseFile($this->file)[$key] ?? [];

        foreach ($entries as $index => $entry) {
            $missing = array_diff($required, array_keys((array) $entry));
            if ([] !== $missing) {
                throw new InvalidArgumentException(\sprintf('%s : entrée %s n°%d incomplète (%s).', basename($this->file), $key, $index + 1, implode(', ', $missing)));
            }
        }

        return array_values($entries);
    }
}
