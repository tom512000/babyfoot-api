<?php

namespace App\Repository;

use App\Entity\GameMatch;
use App\Entity\GameMatchMode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<GameMatch> */
class GameMatchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameMatch::class);
    }

    /**
     * Matchs d'un mode du plus ancien au plus récent, équipes chargées.
     *
     * @param GameMatchMode $mode mode concerné
     * @return list<GameMatch>
     */
    public function findChronologicalForMode(GameMatchMode $mode): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('w', 'l')
            ->leftJoin('m.winners', 'w')
            ->leftJoin('m.losers', 'l')
            ->where('m.mode = :mode')
            ->setParameter('mode', $mode)
            ->orderBy('m.playedDate', 'ASC')
            ->addOrderBy('m.createdDate', 'ASC')
            ->addOrderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Nombre de matchs d'un mode.
     *
     * @param GameMatchMode $mode mode concerné
     * @return int
     */
    public function countForMode(GameMatchMode $mode): int
    {
        return $this->count(['mode' => $mode]);
    }
}
