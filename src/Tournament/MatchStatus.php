<?php

namespace App\Tournament;

enum MatchStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Played = 'played';
    case Bye = 'bye';
}
