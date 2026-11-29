<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\PlayerRepository;
use App\State\PlayerProcessor;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'players')]
#[ORM\Entity(repositoryClass: PlayerRepository::class)]
#[UniqueEntity(fields: ['nickname'], message: 'Ce pseudo est déjà pris.')]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(normalizationContext: ['groups' => ['player:read', 'player:item']]),
        new Post(security: "is_granted('ROLE_MEMBER')", processor: PlayerProcessor::class),
        new Patch(security: "is_granted('ROLE_MEMBER')", processor: PlayerProcessor::class),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: PlayerProcessor::class),
    ],
    normalizationContext: ['groups' => ['player:read']],
    denormalizationContext: ['groups' => ['player:write']],
    order: ['nickname' => 'ASC'],
)]
class Player
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['player:read', 'game_match:read'])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['player:read', 'player:write', 'game_match:read'])]
    #[Assert\Length(max: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['player:read', 'player:write', 'game_match:read'])]
    #[Assert\Length(max: 100)]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['player:read', 'player:write', 'game_match:read'])]
    #[Assert\NotBlank(message: 'Le pseudo est obligatoire.')]
    #[Assert\Length(max: 50)]
    private ?string $nickname = null;

    #[ORM\OneToOne(inversedBy: 'player', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['player:read', 'game_match:read'])]
    private ?File $avatar = null;

    #[ORM\Column(options: ['default' => false])]
    #[Groups(['player:read', 'player:write'])]
    private bool $archived = false;

    #[ORM\Column]
    #[Groups(['player:read'])]
    private DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups(['player:read'])]
    private ?DateTime $editedTime = null;

    /** @var Collection<int, GameMatch> */
    #[ORM\ManyToMany(targetEntity: GameMatch::class, mappedBy: 'winners')]
    private Collection $winGameMatches;

    /** @var Collection<int, GameMatch> */
    #[ORM\ManyToMany(targetEntity: GameMatch::class, mappedBy: 'losers')]
    private Collection $loseGameMatches;

    /** @var Collection<int, PlayerStats> */
    #[ORM\OneToMany(targetEntity: PlayerStats::class, mappedBy: 'player')]
    #[Groups(['player:item'])]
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
        $this->nickname = null === $nickname ? null : trim($nickname);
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

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function setArchived(bool $archived): static
    {
        $this->archived = $archived;
        $this->editedTime = new DateTime();

        return $this;
    }

    public function getCreatedDate(): DateTime
    {
        return $this->createdDate;
    }

    public function getEditedTime(): ?DateTime
    {
        return $this->editedTime;
    }

    /** @return Collection<int, GameMatch> */
    public function getWinGameMatches(): Collection
    {
        return $this->winGameMatches;
    }

    /** @return Collection<int, GameMatch> */
    public function getLoseGameMatches(): Collection
    {
        return $this->loseGameMatches;
    }

    /**
     * Indique si le joueur a au moins un match.
     *
     * @return bool
     */
    public function hasPlayedMatches(): bool
    {
        return !$this->winGameMatches->isEmpty() || !$this->loseGameMatches->isEmpty();
    }

    /** @return Collection<int, PlayerStats> */
    public function getPlayerStats(): Collection
    {
        return $this->playerStats;
    }

    /**
     * Nom affiché : pseudo, sinon prénom et nom.
     *
     * @return string
     */
    public function displayName(): string
    {
        return $this->nickname ?? trim(($this->firstName ?? '').' '.($this->lastName ?? ''));
    }
}
