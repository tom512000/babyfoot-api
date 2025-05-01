<?php

namespace App\Entity;

use App\Repository\GameMatchRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: GameMatchRepository::class)]
class GameMatch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups([
        'player:get',
    ])]
    private ?Uuid $id;

    /**
     * @var Collection<int, Player>
     */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'winGameMatches')]
    #[Groups([
        'player:get',
    ])]
    private Collection $winners;

    /**
     * @var Collection<int, Player>
     */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'loseGameMatches')]
    #[Groups([
        'player:get',
    ])]
    private Collection $losers;

    #[ORM\Column]
    #[Groups([
        'player:get',
    ])]
    private ?int $scoreWinners = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
    ])]
    private ?int $scorelosers = null;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'player:get',
    ])]
    private ?DateTime $playedDate = null;

    #[ORM\ManyToOne(inversedBy: 'gameMatches')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups([
        'player:get',
    ])]
    private ?GameMatchMode $mode = null;

    #[ORM\ManyToOne(inversedBy: 'gameMatches')]
    private ?Regulation $regulation = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->winners = new ArrayCollection();
        $this->losers = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function setId(Uuid $id): static
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return Collection<int, Player>
     */
    public function getWinners(): Collection
    {
        return $this->winners;
    }

    public function addWinner(Player $winner): static
    {
        if (!$this->winners->contains($winner)) {
            $this->winners->add($winner);
        }

        return $this;
    }

    public function removeWinner(Player $winner): static
    {
        $this->winners->removeElement($winner);

        return $this;
    }

    /**
     * @return Collection<int, Player>
     */
    public function getlosers(): Collection
    {
        return $this->losers;
    }

    public function addloser(Player $loser): static
    {
        if (!$this->losers->contains($loser)) {
            $this->losers->add($loser);
        }

        return $this;
    }

    public function removeloser(Player $loser): static
    {
        $this->losers->removeElement($loser);

        return $this;
    }

    public function getScoreWinners(): ?int
    {
        return $this->scoreWinners;
    }

    public function setScoreWinners(int $scoreWinners): static
    {
        $this->scoreWinners = $scoreWinners;

        return $this;
    }

    public function getScorelosers(): ?int
    {
        return $this->scorelosers;
    }

    public function setScorelosers(int $scorelosers): static
    {
        $this->scorelosers = $scorelosers;

        return $this;
    }

    public function getPlayedDate(): ?DateTime
    {
        return $this->playedDate;
    }

    public function setPlayedDate(?DateTime $playedDate): static
    {
        $this->playedDate = $playedDate;

        return $this;
    }

    public function getMode(): ?GameMatchMode
    {
        return $this->mode;
    }

    public function setMode(?GameMatchMode $mode): static
    {
        $this->mode = $mode;

        return $this;
    }

    public function getRegulation(): ?Regulation
    {
        return $this->regulation;
    }

    public function setRegulation(?Regulation $regulation): static
    {
        $this->regulation = $regulation;

        return $this;
    }
}
