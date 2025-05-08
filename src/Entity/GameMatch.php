<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\GameMatchRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'game_matches')]
#[ORM\Entity(repositoryClass: GameMatchRepository::class)]
#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/game_matches',
        normalizationContext: ['groups' => ['game_match:getAll']],
    ),
    new Get(
        uriTemplate: '/game_matches/{id}',
        normalizationContext: ['groups' => ['game_match:get']],
    ),
    new Post(
        uriTemplate: '/game_matches',
        denormalizationContext: ['groups' => ['game_match:post']],
    ),
    new Patch(
        uriTemplate: '/game_matches/{id}',
        denormalizationContext: ['groups' => ['game_match:patch']],
    ),
    new Delete(
        uriTemplate: '/game_matches/{id}',
        normalizationContext: ['groups' => ['game_match:delete']],
    ),
])]
class GameMatch
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
        'player:get',
    ])]
    private ?UuidInterface $id = null;

    /**
     * @var Collection<int, Player>
     */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'winGameMatches')]
    #[ORM\JoinTable(name: 'game_match_player_winner')]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
        'player:get',
    ])]
    private Collection $winners;

    /**
     * @var Collection<int, Player>
     */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'loseGameMatches')]
    #[ORM\JoinTable(name: 'game_match_player_loser')]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
        'player:get',
    ])]
    private Collection $losers;

    #[ORM\Column]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
        'player:get',
    ])]
    private ?int $scoreWinners = null;

    #[ORM\Column]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
        'player:get',
    ])]
    private ?int $scorelosers = null;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
        'player:get',
    ])]
    private ?DateTime $playedDate = null;

    #[ORM\ManyToOne(inversedBy: 'gameMatches')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
        'player:get',
    ])]
    private ?GameMatchMode $mode = null;

    #[ORM\ManyToOne(inversedBy: 'gameMatches')]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?Regulation $regulation = null;

    public function __construct()
    {
        $this->winners = new ArrayCollection();
        $this->losers = new ArrayCollection();
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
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
