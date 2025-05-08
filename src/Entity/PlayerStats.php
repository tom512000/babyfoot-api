<?php

namespace App\Entity;

use App\Repository\PlayerStatsRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'player_stats')]
#[ORM\Entity(repositoryClass: PlayerStatsRepository::class)]
class PlayerStats
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?UuidInterface $id = null;

    #[ORM\ManyToOne(inversedBy: 'playerStats')]
    private ?Player $player = null;

    #[ORM\ManyToOne(inversedBy: 'playerStats')]
    private ?GameMatchMode $mode = null;

    #[ORM\ManyToOne(inversedBy: 'playerStats')]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?Rank $rank = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $currentPoints;

    #[ORM\Column]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $minPoints;

    #[ORM\Column]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $maxPoints;

    #[ORM\Column]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    private ?DateTime $editedDate = null;

    public function __construct()
    {
        $this->currentPoints = 0;
        $this->minPoints = 0;
        $this->maxPoints = 0;
        $this->createdDate = new DateTime();
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    public function getPlayer(): ?Player
    {
        return $this->player;
    }

    public function setPlayer(?Player $player): static
    {
        $this->player = $player;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getMode(): ?GameMatchMode
    {
        return $this->mode;
    }

    public function setMode(?GameMatchMode $mode): static
    {
        $this->mode = $mode;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getRank(): ?Rank
    {
        return $this->rank;
    }

    public function setRank(?Rank $rank): static
    {
        $this->rank = $rank;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getCurrentPoints(): ?int
    {
        return $this->currentPoints;
    }

    public function setCurrentPoints(int $currentPoints): static
    {
        $this->currentPoints = $currentPoints;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getMinPoints(): ?int
    {
        return $this->minPoints;
    }

    public function setMinPoints(int $minPoints): static
    {
        $this->minPoints = $minPoints;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getMaxPoints(): ?int
    {
        return $this->maxPoints;
    }

    public function setMaxPoints(int $maxPoints): static
    {
        $this->maxPoints = $maxPoints;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getCreatedDate(): ?DateTime
    {
        return $this->createdDate;
    }

    public function setCreatedDate(DateTime $createdDate): static
    {
        $this->createdDate = $createdDate;

        return $this;
    }

    public function getEditedDate(): ?DateTime
    {
        return $this->editedDate;
    }

    public function setEditedDate(?DateTime $editedDate): static
    {
        $this->editedDate = $editedDate;

        return $this;
    }
}
