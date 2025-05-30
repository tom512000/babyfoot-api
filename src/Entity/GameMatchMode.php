<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Controller\LeaderboardModeController;
use App\Repository\GameMatchModeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'game_match_modes')]
#[ORM\Entity(repositoryClass: GameMatchModeRepository::class)]
#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/game_match_modes',
        normalizationContext: ['groups' => ['game_match_mode:getAll']],
    ),
    new GetCollection(
        uriTemplate: '/game_match_modes/{id}/leaderboard',
        controller: LeaderboardModeController::class,
        normalizationContext: ['groups' => ['game_match_mode:getAll']],
    ),
    new Get(
        uriTemplate: '/game_match_modes/{id}',
        normalizationContext: ['groups' => ['game_match_mode:get']],
    ),
    new Post(
        uriTemplate: '/game_match_modes',
        denormalizationContext: ['groups' => ['game_match_mode:post']],
    ),
    new Patch(
        uriTemplate: '/game_match_modes/{id}',
        denormalizationContext: ['groups' => ['game_match_mode:patch']],
    ),
    new Delete(
        uriTemplate: '/game_match_modes/{id}',
        normalizationContext: ['groups' => ['game_match_mode:delete']],
    ),
])]
class GameMatchMode
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $description = null;

    #[ORM\OneToOne(inversedBy: 'gameMatchMode', cascade: ['persist', 'remove'])]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?File $image = null;

    #[ORM\Column]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $totalPlayerNumber = null;

    #[ORM\Column]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $teamPlayerNumber = null;

    #[ORM\Column]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?int $winPoints = null;

    #[ORM\Column]
    #[Groups([
        'game_match_mode:getAll',
        'game_match_mode:get',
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
        $this->gameMatches = new ArrayCollection();
        $this->playerStats = new ArrayCollection();
    }

    public function getId(): ?UuidInterface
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
