<?php

namespace App\Tournament;

enum TournamentFormat: string
{
    case SingleElimination = 'single_elimination';
    case DoubleElimination = 'double_elimination';
    case RoundRobin = 'round_robin';
    case GroupsKnockout = 'groups_knockout';

    /**
     * Indique si le format peut déjà être joué.
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return match ($this) {
            self::SingleElimination, self::RoundRobin, self::GroupsKnockout => true,
            self::DoubleElimination => false,
        };
    }
}
