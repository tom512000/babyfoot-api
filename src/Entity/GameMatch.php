<?php

namespace App\Entity;

use App\Repository\GameMatchRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: GameMatchRepository::class)]
class GameMatch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    private ?Uuid $id;

    /**
     * @var Collection<int, Player>
     */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'winGameMatches')]
    private Collection $winners;

    /**
     * @var Collection<int, Player>
     */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'looseGameMatches')]
    private Collection $loosers;

    #[ORM\Column]
    private ?int $scoreWinners = null;

    #[ORM\Column]
    private ?int $scoreLoosers = null;

    #[ORM\Column(nullable: true)]
    private ?DateTime $playedDate = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->winners = new ArrayCollection();
        $this->loosers = new ArrayCollection();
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
    public function getLoosers(): Collection
    {
        return $this->loosers;
    }

    public function addLooser(Player $looser): static
    {
        if (!$this->loosers->contains($looser)) {
            $this->loosers->add($looser);
        }

        return $this;
    }

    public function removeLooser(Player $looser): static
    {
        $this->loosers->removeElement($looser);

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

    public function getScoreLoosers(): ?int
    {
        return $this->scoreLoosers;
    }

    public function setScoreLoosers(int $scoreLoosers): static
    {
        $this->scoreLoosers = $scoreLoosers;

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
}
