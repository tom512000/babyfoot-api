<?php

namespace App\Command;

use App\Ranking\StatsUpdater;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:stats:recompute', description: 'Recalcule points, victoires/défaites et rangs de tous les joueurs à partir de l\'historique des matchs.')]
final class RecomputeStatsCommand extends Command
{
    public function __construct(private readonly StatsUpdater $stats)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->stats->recomputeAll();
        (new SymfonyStyle($input, $output))->success('Statistiques recalculées.');

        return Command::SUCCESS;
    }
}
