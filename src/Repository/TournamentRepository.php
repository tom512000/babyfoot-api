<?php

namespace App\Repository;

use App\Entity\GameMatchMode;
use App\Entity\Tournament;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Tournament> */
class TournamentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tournament::class);
    }

    /**
     * Nombre de tournois d'un mode.
     *
     * @param GameMatchMode $mode mode concerné
     * @return int
     */
    public function countForMode(GameMatchMode $mode): int
    {
        return $this->count(['mode' => $mode]);
    }
}
