<?php

namespace App\Tournament;

enum MatchStage: string
{
    case League = 'league';
    case Group = 'group';
    case Main = 'main';
    case Losers = 'losers';
    case GrandFinal = 'grand_final';
    case ThirdPlace = 'third_place';
}
