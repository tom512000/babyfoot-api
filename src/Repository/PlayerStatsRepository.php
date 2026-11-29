<?php

namespace App\Repository;

use App\Entity\GameMatchMode;
use App\Entity\PlayerStats;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PlayerStats> */
class PlayerStatsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlayerStats::class);
    }

    /**
     * Classement d'un mode, joueurs archivés exclus.
     *
     * @param GameMatchMode $mode mode concerné
     * @return list<PlayerStats>
     */
    public function findLeaderboard(GameMatchMode $mode): array
    {
        return $this->createQueryBuilder('ps')
            ->addSelect('p', 'a', 'r', 'ri')
            ->innerJoin('ps.player', 'p')
            ->leftJoin('p.avatar', 'a')
            ->leftJoin('ps.rank', 'r')
            ->leftJoin('r.image', 'ri')
            ->where('ps.mode = :mode')
            ->andWhere('p.archived = false')
            ->setParameter('mode', $mode)
            ->orderBy('ps.currentPoints', 'DESC')
            ->addOrderBy('ps.wins', 'DESC')
            ->addOrderBy('p.nickname', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
