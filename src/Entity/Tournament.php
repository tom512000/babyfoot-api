<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Controller\TournamentBracketController;
use App\Controller\TournamentDrawController;
use App\Controller\TournamentStartController;
use App\Repository\TournamentRepository;
use App\State\TournamentProcessor;
use App\Tournament\TeamFormation;
use App\Tournament\TournamentFormat;
use App\Tournament\TournamentStatus;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Table(name: 'tournaments')]
#[ORM\Entity(repositoryClass: TournamentRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Get(
            uriTemplate: '/tournaments/{id}/bracket',
            controller: TournamentBracketController::class,
            openapi: new OpenApiOperation(
                summary: 'Tableau du tournoi',
                description: 'Équipes, participants, rencontres avec leurs manches et classement (championnat).',
            ),
            name: 'tournament_bracket',
        ),
        new Post(security: "is_granted('ROLE_ADMIN')", processor: TournamentProcessor::class),
        new Post(
            uriTemplate: '/tournaments/{id}/start',
            controller: TournamentStartController::class,
            security: "is_granted('ROLE_ADMIN')",
            read: true,
            deserialize: false,
            validate: false,
            write: false,
            openapi: new OpenApiOperation(
                summary: 'Lancer le tournoi',
                description: 'Forme les équipes si besoin, génère les rencontres et renvoie le tableau.',
            ),
            name: 'tournament_start',
        ),
        new Post(
            uriTemplate: '/tournaments/{id}/draw',
            controller: TournamentDrawController::class,
            security: "is_granted('ROLE_ADMIN')",
            read: true,
            deserialize: false,
            validate: false,
            write: false,
            openapi: new OpenApiOperation(
                summary: 'Tirer les équipes au sort',
                description: 'En formation « Équipes au hasard », forme les équipes à partir des participants avant le lancement. Peut être relancé.',
            ),
            name: 'tournament_draw',
        ),
        new Patch(security: "is_granted('ROLE_ADMIN')", processor: TournamentProcessor::class),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: TournamentProcessor::class),
    ],
    normalizationContext: ['groups' => ['tournament:read']],
    denormalizationContext: ['groups' => ['tournament:write']],
    order: ['createdDate' => 'DESC'],
)]
class Tournament
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['tournament:read', 'game_match:read'])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['tournament:read', 'tournament:write', 'game_match:read'])]
    #[Assert\NotBlank(message: 'Le nom du tournoi est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['tournament:read', 'tournament:write'])]
    #[Assert\Length(max: 2000)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['tournament:read', 'tournament:write'])]
    #[Assert\NotNull(message: 'Le mode de jeu est obligatoire.')]
    private ?GameMatchMode $mode = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['tournament:read', 'tournament:write'])]
    private ?Regulation $regulation = null;

    #[ORM\Column(length: 30, enumType: TournamentFormat::class)]
    #[Groups(['tournament:read', 'tournament:write'])]
    #[Assert\NotNull(message: 'Le format est obligatoire.')]
    private ?TournamentFormat $format = null;

    #[ORM\Column(length: 20, enumType: TeamFormation::class)]
    #[Groups(['tournament:read', 'tournament:write'])]
    #[Assert\NotNull(message: 'La formation des équipes est obligatoire.')]
    private ?TeamFormation $teamFormation = TeamFormation::Seeded;

    #[ORM\Column]
    #[Groups(['tournament:read', 'tournament:write'])]
    private bool $countsForRanking = true;

    #[ORM\Column]
    #[Groups(['tournament:read', 'tournament:write'])]
    #[Assert\Choice(choices: [1, 3, 5], message: 'Une rencontre se joue en 1, 3 ou 5 manches.')]
    private int $bestOf = 1;

    #[ORM\Column]
    #[Groups(['tournament:read', 'tournament:write'])]
    private bool $thirdPlaceMatch = false;

    #[ORM\Column(nullable: true)]
    #[Groups(['tournament:read', 'tournament:write'])]
    #[Assert\Range(min: 1, max: 16)]
    private ?int $groupCount = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['tournament:read', 'tournament:write'])]
    #[Assert\Range(min: 1, max: 8)]
    private ?int $qualifiersPerGroup = null;

    #[ORM\Column(length: 20, enumType: TournamentStatus::class)]
    #[Groups(['tournament:read'])]
    private TournamentStatus $status = TournamentStatus::Draft;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['tournament:read'])]
    private ?TournamentTeam $winner = null;

    /** @var Collection<int, Player> */
    #[ORM\ManyToMany(targetEntity: Player::class)]
    #[ORM\JoinTable(name: 'tournament_participants')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(onDelete: 'CASCADE')]
    #[Groups(['tournament:write'])]
    private Collection $participants;

    /** @var Collection<int, TournamentTeam> */
    #[ORM\OneToMany(targetEntity: TournamentTeam::class, mappedBy: 'tournament', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['seed' => 'ASC', 'name' => 'ASC'])]
    private Collection $teams;

    /** @var Collection<int, TournamentMatch> */
    #[ORM\OneToMany(targetEntity: TournamentMatch::class, mappedBy: 'tournament', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['round' => 'ASC', 'position' => 'ASC'])]
    private Collection $matches;

    #[ORM\Column]
    #[Groups(['tournament:read'])]
    private DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups(['tournament:read'])]
    private ?DateTime $startedDate = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['tournament:read'])]
    private ?DateTime $finishedDate = null;

    public function __construct()
    {
        $this->participants = new ArrayCollection();
        $this->teams = new ArrayCollection();
        $this->matches = new ArrayCollection();
        $this->createdDate = new DateTime();
    }

    /**
     * Vérifie que le format est disponible et que les participants peuvent jouer.
     *
     * @param ExecutionContextInterface $context contexte de validation
     * @return void
     */
    #[Assert\Callback]
    public function validateSetup(ExecutionContextInterface $context): void
    {
        if (null !== $this->format && !$this->format->isAvailable()) {
            $context->buildViolation('Ce format n\'est pas encore disponible.')
                ->atPath('format')
                ->addViolation();
        }

        if (TournamentFormat::GroupsKnockout === $this->format) {
            if (null === $this->groupCount) {
                $context->buildViolation('Indiquez le nombre de poules.')->atPath('groupCount')->addViolation();
            }
            if (null === $this->qualifiersPerGroup) {
                $context->buildViolation('Indiquez le nombre de qualifiés par poule.')->atPath('qualifiersPerGroup')->addViolation();
            }
            if (null !== $this->groupCount && null !== $this->qualifiersPerGroup && $this->groupCount * $this->qualifiersPerGroup < 2) {
                $context->buildViolation('La phase finale demande au moins 2 qualifiés.')->atPath('qualifiersPerGroup')->addViolation();
            }
        }

        foreach ($this->participants as $player) {
            if ($player->isArchived()) {
                $context->buildViolation('{{ player }} est archivé et ne peut pas participer.')
                    ->setParameter('{{ player }}', $player->displayName())
                    ->atPath('participants')
                    ->addViolation();
            }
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
        $description = null === $description ? null : trim($description);
        $this->description = '' === $description ? null : $description;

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

    public function getFormat(): ?TournamentFormat
    {
        return $this->format;
    }

    public function setFormat(?TournamentFormat $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getTeamFormation(): ?TeamFormation
    {
        return $this->teamFormation;
    }

    public function setTeamFormation(?TeamFormation $teamFormation): static
    {
        $this->teamFormation = $teamFormation;

        return $this;
    }

    public function countsForRanking(): bool
    {
        return $this->countsForRanking;
    }

    public function getCountsForRanking(): bool
    {
        return $this->countsForRanking;
    }

    public function setCountsForRanking(bool $countsForRanking): static
    {
        $this->countsForRanking = $countsForRanking;

        return $this;
    }

    public function getBestOf(): int
    {
        return $this->bestOf;
    }

    public function setBestOf(int $bestOf): static
    {
        $this->bestOf = $bestOf;

        return $this;
    }

    /**
     * Manches à gagner pour remporter une rencontre.
     *
     * @return int
     */
    public function winsNeeded(): int
    {
        return intdiv($this->bestOf, 2) + 1;
    }

    public function hasThirdPlaceMatch(): bool
    {
        return $this->thirdPlaceMatch;
    }

    public function getThirdPlaceMatch(): bool
    {
        return $this->thirdPlaceMatch;
    }

    public function setThirdPlaceMatch(bool $thirdPlaceMatch): static
    {
        $this->thirdPlaceMatch = $thirdPlaceMatch;

        return $this;
    }

    public function getGroupCount(): ?int
    {
        return $this->groupCount;
    }

    public function setGroupCount(?int $groupCount): static
    {
        $this->groupCount = $groupCount;

        return $this;
    }

    public function getQualifiersPerGroup(): ?int
    {
        return $this->qualifiersPerGroup;
    }

    public function setQualifiersPerGroup(?int $qualifiersPerGroup): static
    {
        $this->qualifiersPerGroup = $qualifiersPerGroup;

        return $this;
    }

    public function getStatus(): TournamentStatus
    {
        return $this->status;
    }

    public function isDraft(): bool
    {
        return TournamentStatus::Draft === $this->status;
    }

    /**
     * Passe le tournoi en cours.
     *
     * @return void
     */
    public function start(): void
    {
        $this->status = TournamentStatus::InProgress;
        $this->startedDate = new DateTime();
    }

    /**
     * Termine le tournoi avec son vainqueur, ou le rouvre si aucun.
     *
     * @param TournamentTeam|null $winner équipe gagnante
     * @return void
     */
    public function conclude(?TournamentTeam $winner): void
    {
        if (null === $winner) {
            $this->status = TournamentStatus::InProgress;
            $this->winner = null;
            $this->finishedDate = null;

            return;
        }

        if ($this->winner !== $winner || TournamentStatus::Finished !== $this->status) {
            $this->finishedDate = new DateTime();
        }
        $this->status = TournamentStatus::Finished;
        $this->winner = $winner;
    }

    public function getWinner(): ?TournamentTeam
    {
        return $this->winner;
    }

    /** @return Collection<int, Player> */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(Player $player): static
    {
        if (!$this->participants->contains($player)) {
            $this->participants->add($player);
        }

        return $this;
    }

    public function removeParticipant(Player $player): static
    {
        $this->participants->removeElement($player);

        return $this;
    }

    /** @return Collection<int, TournamentTeam> */
    public function getTeams(): Collection
    {
        return $this->teams;
    }

    public function addTeam(TournamentTeam $team): static
    {
        if (!$this->teams->contains($team)) {
            $this->teams->add($team);
            $team->setTournament($this);
        }

        return $this;
    }

    #[Groups(['tournament:read'])]
    public function getTeamCount(): int
    {
        return $this->teams->count();
    }

    /** @return Collection<int, TournamentMatch> */
    public function getMatches(): Collection
    {
        return $this->matches;
    }

    public function addMatch(TournamentMatch $match): static
    {
        if (!$this->matches->contains($match)) {
            $this->matches->add($match);
        }

        return $this;
    }

    public function getCreatedDate(): DateTime
    {
        return $this->createdDate;
    }

    public function getStartedDate(): ?DateTime
    {
        return $this->startedDate;
    }

    public function getFinishedDate(): ?DateTime
    {
        return $this->finishedDate;
    }
}
