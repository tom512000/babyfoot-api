<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\PlayerRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'players')]
#[ORM\Entity(repositoryClass: PlayerRepository::class)]
#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/players',
        normalizationContext: ['groups' => ['player:getAll']],
    ),
    new Get(
        uriTemplate: '/players/{id}',
        normalizationContext: ['groups' => ['player:get']],
    ),
    new Post(
        uriTemplate: '/players',
        denormalizationContext: ['groups' => ['player:post']],
    ),
    new Patch(
        uriTemplate: '/players/{id}',
        denormalizationContext: ['groups' => ['player:patch']],
    ),
    new Delete(
        uriTemplate: '/players/{id}',
        normalizationContext: ['groups' => ['player:delete']],
    ),
])]
class Player
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $firstName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $nickname = null;

    #[ORM\OneToOne(inversedBy: 'player', cascade: ['persist', 'remove'])]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?File $avatar = null;

    #[ORM\Column]
    #[Groups([
        'player:getAll',
        'player:get',
    ])]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'player:getAll',
        'player:get',
    ])]
    private ?DateTime $editedTime = null;

    /**
     * @var Collection<int, GameMatch>
     */
    #[ORM\ManyToMany(targetEntity: GameMatch::class, mappedBy: 'winners')]
    #[Groups([
        'player:get',
    ])]
    private Collection $winGameMatches;

    /**
     * @var Collection<int, GameMatch>
     */
    #[ORM\ManyToMany(targetEntity: GameMatch::class, mappedBy: 'losers')]
    #[Groups([
        'player:get',
    ])]
    private Collection $loseGameMatches;

    /**
     * @var Collection<int, PlayerStats>
     */
    #[ORM\OneToMany(targetEntity: PlayerStats::class, mappedBy: 'player')]
    private Collection $playerStats;

    public function __construct()
    {
        $this->createdDate = new DateTime();
        $this->winGameMatches = new ArrayCollection();
        $this->loseGameMatches = new ArrayCollection();
        $this->playerStats = new ArrayCollection();
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName;
        $this->editedTime = new DateTime();

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName;
        $this->editedTime = new DateTime();

        return $this;
    }

    public function getNickname(): ?string
    {
        return $this->nickname;
    }

    public function setNickname(?string $nickname): static
    {
        $this->nickname = $nickname;
        $this->editedTime = new DateTime();

        return $this;
    }

    public function getAvatar(): ?File
    {
        return $this->avatar;
    }

    public function setAvatar(?File $avatar): static
    {
        $this->avatar = $avatar;
        $this->editedTime = new DateTime();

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

    public function getEditedTime(): ?DateTime
    {
        return $this->editedTime;
    }

    public function setEditedTime(?DateTime $editedTime): static
    {
        $this->editedTime = $editedTime;

        return $this;
    }

    /**
     * @return Collection<int, GameMatch>
     */
    public function getWinGameMatches(): Collection
    {
        return $this->winGameMatches;
    }

    public function addWinGameMatch(GameMatch $winGameMatch): static
    {
        if (!$this->winGameMatches->contains($winGameMatch)) {
            $this->winGameMatches->add($winGameMatch);
            $winGameMatch->addWinner($this);
        }

        return $this;
    }

    public function removeWinGameMatch(GameMatch $winGameMatch): static
    {
        if ($this->winGameMatches->removeElement($winGameMatch)) {
            $winGameMatch->removeWinner($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, GameMatch>
     */
    public function getloseGameMatches(): Collection
    {
        return $this->loseGameMatches;
    }

    public function addloseGameMatch(GameMatch $loseGameMatch): static
    {
        if (!$this->loseGameMatches->contains($loseGameMatch)) {
            $this->loseGameMatches->add($loseGameMatch);
            $loseGameMatch->addloser($this);
        }

        return $this;
    }

    public function removeloseGameMatch(GameMatch $loseGameMatch): static
    {
        if ($this->loseGameMatches->removeElement($loseGameMatch)) {
            $loseGameMatch->removeloser($this);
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
            $playerStat->setPlayer($this);
        }

        return $this;
    }

    public function removePlayerStat(PlayerStats $playerStat): static
    {
        if ($this->playerStats->removeElement($playerStat)) {
            // set the owning side to null (unless already changed)
            if ($playerStat->getPlayer() === $this) {
                $playerStat->setPlayer(null);
            }
        }

        return $this;
    }
}
