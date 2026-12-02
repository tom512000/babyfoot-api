<?php

namespace App\Tournament;

enum TournamentStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Finished = 'finished';
}
