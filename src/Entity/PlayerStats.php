<?php

namespace App\Entity;

use App\Repository\PlayerStatsRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Table(name: 'player_stats')]
#[ORM\UniqueConstraint(name: 'uniq_player_stats_player_mode', columns: ['player_id', 'mode_id'])]
#[ORM\Entity(repositoryClass: PlayerStatsRepository::class)]
class PlayerStats
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['player:item'])]
    private ?UuidInterface $id = null;

    #[ORM\ManyToOne(inversedBy: 'playerStats')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $player;

    #[ORM\ManyToOne(inversedBy: 'playerStats')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['player:item'])]
    private GameMatchMode $mode;

    #[ORM\ManyToOne(inversedBy: 'playerStats')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['player:item'])]
    private ?Rank $rank = null;

    #[ORM\Column]
    #[Groups(['player:item'])]
    private int $currentPoints = 0;

    #[ORM\Column]
    #[Groups(['player:item'])]
    private int $minPoints = 0;

    #[ORM\Column]
    #[Groups(['player:item'])]
    private int $maxPoints = 0;

    #[ORM\Column(options: ['default' => 0])]
    #[Groups(['player:item'])]
    private int $wins = 0;

    #[ORM\Column(options: ['default' => 0])]
    #[Groups(['player:item'])]
    private int $losses = 0;

    #[ORM\Column]
    private DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    private ?DateTime $editedDate = null;

    public function __construct(Player $player, GameMatchMode $mode)
    {
        $this->player = $player;
        $this->mode = $mode;
        $this->createdDate = new DateTime();
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    public function getPlayer(): Player
    {
        return $this->player;
    }

    public function getMode(): GameMatchMode
    {
        return $this->mode;
    }

    public function getRank(): ?Rank
    {
        return $this->rank;
    }

    public function getCurrentPoints(): int
    {
        return $this->currentPoints;
    }

    public function getMinPoints(): int
    {
        return $this->minPoints;
    }

    public function getMaxPoints(): int
    {
        return $this->maxPoints;
    }

    public function getWins(): int
    {
        return $this->wins;
    }

    public function getLosses(): int
    {
        return $this->losses;
    }

    public function getMatches(): int
    {
        return $this->wins + $this->losses;
    }

    /**
     * Remplace les statistiques calculées.
     *
     * @param int $currentPoints points actuels
     * @param int $minPoints plus bas total atteint
     * @param int $maxPoints meilleur total atteint
     * @param int $wins victoires
     * @param int $losses défaites
     * @param Rank|null $rank rang correspondant
     * @return void
     */
    public function update(int $currentPoints, int $minPoints, int $maxPoints, int $wins, int $losses, ?Rank $rank): void
    {
        if ($this->currentPoints === $currentPoints && $this->minPoints === $minPoints && $this->maxPoints === $maxPoints
            && $this->wins === $wins && $this->losses === $losses && $this->rank === $rank) {
            return;
        }

        $this->currentPoints = $currentPoints;
        $this->minPoints = $minPoints;
        $this->maxPoints = $maxPoints;
        $this->wins = $wins;
        $this->losses = $losses;
        $this->rank = $rank;
        $this->editedDate = new DateTime();
    }

    public function setRank(?Rank $rank): void
    {
        if ($this->rank !== $rank) {
            $this->rank = $rank;
            $this->editedDate = new DateTime();
        }
    }

    public function getCreatedDate(): DateTime
    {
        return $this->createdDate;
    }

    public function getEditedDate(): ?DateTime
    {
        return $this->editedDate;
    }
}
