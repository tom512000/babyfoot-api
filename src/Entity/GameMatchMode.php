<?php

namespace App\Entity;

use App\Repository\GameMatchModeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: GameMatchModeRepository::class)]
class GameMatchMode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?Uuid $id;

    #[ORM\Column(length: 255)]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $description = null;

    #[ORM\OneToOne(inversedBy: 'gameMatchMode', cascade: ['persist', 'remove'])]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?File $image = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $totalPlayerNumber = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $teamPlayerNumber = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $winPoints = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $losePoints = null;

    /**
     * @var Collection<int, GameMatch>
     */
    #[ORM\OneToMany(targetEntity: GameMatch::class, mappedBy: 'mode')]
    private Collection $gameMatches;

    /**
     * @var Collection<int, PlayerStats>
     */
    #[ORM\OneToMany(targetEntity: PlayerStats::class, mappedBy: 'mode')]
    #[Groups([
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private Collection $playerStats;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->gameMatches = new ArrayCollection();
        $this->playerStats = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getImage(): ?File
    {
        return $this->image;
    }

    public function setImage(?File $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getTotalPlayerNumber(): ?int
    {
        return $this->totalPlayerNumber;
    }

    public function setTotalPlayerNumber(int $totalPlayerNumber): static
    {
        $this->totalPlayerNumber = $totalPlayerNumber;

        return $this;
    }

    public function getTeamPlayerNumber(): ?int
    {
        return $this->teamPlayerNumber;
    }

    public function setTeamPlayerNumber(int $teamPlayerNumber): static
    {
        $this->teamPlayerNumber = $teamPlayerNumber;

        return $this;
    }

    public function getWinPoints(): ?int
    {
        return $this->winPoints;
    }

    public function setWinPoints(int $winPoints): static
    {
        $this->winPoints = $winPoints;

        return $this;
    }

    public function getLosePoints(): ?int
    {
        return $this->losePoints;
    }

    public function setLosePoints(int $losePoints): static
    {
        $this->losePoints = $losePoints;

        return $this;
    }

    /**
     * @return Collection<int, GameMatch>
     */
    public function getGameMatches(): Collection
    {
        return $this->gameMatches;
    }

    public function addGameMatch(GameMatch $gameMatch): static
    {
        if (!$this->gameMatches->contains($gameMatch)) {
            $this->gameMatches->add($gameMatch);
            $gameMatch->setMode($this);
        }

        return $this;
    }

    public function removeGameMatch(GameMatch $gameMatch): static
    {
        if ($this->gameMatches->removeElement($gameMatch)) {
            // set the owning side to null (unless already changed)
            if ($gameMatch->getMode() === $this) {
                $gameMatch->setMode(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PlayerStats>
     */
    public function getPlayerStats(): Collection
    {
        return $this->playerStats;
    }

    public function addPlayerStat(PlayerStats $playerStat): static
    {
        if (!$this->playerStats->contains($playerStat)) {
            $this->playerStats->add($playerStat);
            $playerStat->setMode($this);
        }

        return $this;
    }

    public function removePlayerStat(PlayerStats $playerStat): static
    {
        if ($this->playerStats->removeElement($playerStat)) {
            // set the owning side to null (unless already changed)
            if ($playerStat->getMode() === $this) {
                $playerStat->setMode(null);
            }
        }

        return $this;
    }
}
