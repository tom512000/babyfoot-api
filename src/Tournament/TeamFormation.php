<?php

namespace App\Tournament;

enum TeamFormation: string
{
    case Seeded = 'seeded';
    case Draw = 'draw';
    case Random = 'random';
}
