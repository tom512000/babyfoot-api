<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Controller\LeaderboardModeController;
use App\Repository\GameMatchModeRepository;
use App\State\GameMatchModeProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Table(name: 'game_match_modes')]
#[ORM\Entity(repositoryClass: GameMatchModeRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Un mode porte déjà ce nom.')]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Get(
            uriTemplate: '/game_match_modes/{id}/leaderboard',
            controller: LeaderboardModeController::class,
            openapi: new OpenApiOperation(
                summary: 'Classement du mode',
                description: 'Joueurs non archivés triés par points, victoires puis pseudo. Réponse : tableau de {position, player, points, rank, wins, losses, matches}.',
            ),
            name: 'game_match_mode_leaderboard',
        ),
        new Post(security: "is_granted('ROLE_ADMIN')", processor: GameMatchModeProcessor::class),
        new Patch(security: "is_granted('ROLE_ADMIN')", processor: GameMatchModeProcessor::class),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: GameMatchModeProcessor::class),
    ],
    normalizationContext: ['groups' => ['mode:read']],
    denormalizationContext: ['groups' => ['mode:write']],
    order: ['teamPlayerNumber' => 'ASC', 'name' => 'ASC'],
)]
class GameMatchMode
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['mode:read', 'game_match:read', 'player:item', 'tournament:read'])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['mode:read', 'mode:write', 'game_match:read', 'player:item', 'tournament:read'])]
    #[Assert\NotBlank(message: 'Le nom du mode est obligatoire.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['mode:read', 'mode:write'])]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    #[ORM\OneToOne(inversedBy: 'gameMatchMode', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['mode:read', 'game_match:read'])]
    private ?File $image = null;

    #[ORM\Column]
    #[Groups(['mode:read'])]
    private ?int $totalPlayerNumber = null;

    #[ORM\Column]
    #[Groups(['mode:read', 'mode:write', 'game_match:read', 'tournament:read'])]
    #[Assert\NotNull(message: 'Le nombre de joueurs par équipe est obligatoire.')]
    #[Assert\Range(min: 1, max: 4)]
    private ?int $teamPlayerNumber = null;

    #[ORM\Column]
    #[Groups(['mode:read', 'mode:write'])]
    #[Assert\NotNull]
    #[Assert\Range(min: 0, max: 1000)]
    private ?int $winPoints = null;

    #[ORM\Column]
    #[Groups(['mode:read', 'mode:write'])]
    #[Assert\NotNull]
    #[Assert\Range(min: -1000, max: 1000)]
    private ?int $losePoints = null;

    /** @var Collection<int, GameMatch> */
    #[ORM\OneToMany(targetEntity: GameMatch::class, mappedBy: 'mode')]
    private Collection $gameMatches;

    /** @var Collection<int, PlayerStats> */
    #[ORM\OneToMany(targetEntity: PlayerStats::class, mappedBy: 'mode')]
    private Collection $playerStats;

    public function __construct()
    {
        $this->gameMatches = new ArrayCollection();
        $this->playerStats = new ArrayCollection();
    }

    /**
     * Vérifie qu'une défaite rapporte moins qu'une victoire.
     *
     * @param ExecutionContextInterface $context contexte de validation
     * @return void
     */
    #[Assert\Callback]
    public function validatePoints(ExecutionContextInterface $context): void
    {
        if (null !== $this->winPoints && null !== $this->losePoints && $this->losePoints >= $this->winPoints) {
            $context->buildViolation('Une défaite doit rapporter moins de points qu\'une victoire.')
                ->atPath('losePoints')
                ->addViolation();
        }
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
        $this->name = trim($name);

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

    public function getTeamPlayerNumber(): ?int
    {
        return $this->teamPlayerNumber;
    }

    /**
     * Définit la taille d'une équipe et le nombre total de joueurs.
     *
     * @param int $teamPlayerNumber joueurs par équipe
     * @return static
     */
    public function setTeamPlayerNumber(int $teamPlayerNumber): static
    {
        $this->teamPlayerNumber = $teamPlayerNumber;
        $this->totalPlayerNumber = $teamPlayerNumber * 2;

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

    /** @return Collection<int, GameMatch> */
    public function getGameMatches(): Collection
    {
        return $this->gameMatches;
    }

    /** @return Collection<int, PlayerStats> */
    public function getPlayerStats(): Collection
    {
        return $this->playerStats;
    }
}
