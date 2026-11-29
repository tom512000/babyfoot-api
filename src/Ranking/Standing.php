<?php

namespace App\Ranking;

final class Standing
{
    public int $points = 0;
    public int $minPoints = 0;
    public int $maxPoints = 0;
    public int $wins = 0;
    public int $losses = 0;

    /**
     * Applique le résultat d'un match, sans descendre sous 0 point.
     *
     * @param bool $won victoire ou défaite
     * @param int $delta points du mode
     * @return void
     */
    public function record(bool $won, int $delta): void
    {
        $this->points = max(0, $this->points + $delta);

        if (0 === $this->wins + $this->losses) {
            $this->minPoints = $this->maxPoints = $this->points;
        } else {
            $this->minPoints = min($this->minPoints, $this->points);
            $this->maxPoints = max($this->maxPoints, $this->points);
        }

        $won ? ++$this->wins : ++$this->losses;
    }
}
