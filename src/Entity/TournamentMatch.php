<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Controller\TournamentGameController;
use App\Controller\TournamentMatchResetController;
use App\Repository\TournamentMatchRepository;
use App\Tournament\MatchStage;
use App\Tournament\MatchStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Table(name: 'tournament_matches')]
#[ORM\Entity(repositoryClass: TournamentMatchRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new Post(
            uriTemplate: '/tournament_matches/{id}/games',
            controller: TournamentGameController::class,
            security: "is_granted('ROLE_MEMBER')",
            read: true,
            deserialize: false,
            validate: false,
            write: false,
            openapi: new OpenApiOperation(
                summary: 'Enregistrer une manche',
                description: 'Corps : {"winner": "a"|"b", "scoreWinners": 10, "scoreLosers": 6, "playedDate": "…" (facultatif)}.',
            ),
            name: 'tournament_match_game',
        ),
        new Post(
            uriTemplate: '/tournament_matches/{id}/reset',
            controller: TournamentMatchResetController::class,
            security: "is_granted('ROLE_ADMIN')",
            read: true,
            deserialize: false,
            validate: false,
            write: false,
            openapi: new OpenApiOperation(
                summary: 'Annuler une rencontre',
                description: 'Supprime ses manches, possible tant que la rencontre suivante n\'a pas été jouée.',
            ),
            name: 'tournament_match_reset',
        ),
    ],
    normalizationContext: ['groups' => ['tournament_match:read']],
)]
class TournamentMatch
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['tournament_match:read', 'game_match:read'])]
    private ?UuidInterface $id = null;

    #[ORM\ManyToOne(inversedBy: 'matches')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['tournament_match:read', 'game_match:read'])]
    private Tournament $tournament;

    #[ORM\Column(length: 20, enumType: MatchStage::class)]
    #[Groups(['tournament_match:read', 'game_match:read'])]
    private MatchStage $stage;

    #[ORM\Column]
    #[Groups(['tournament_match:read', 'game_match:read'])]
    private int $round;

    #[ORM\Column]
    #[Groups(['tournament_match:read'])]
    private int $position;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[Groups(['tournament_match:read'])]
    private ?TournamentTeam $teamA = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[Groups(['tournament_match:read'])]
    private ?TournamentTeam $teamB = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['tournament_match:read'])]
    private ?TournamentTeam $winner = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?TournamentMatch $nextMatch = null;

    #[ORM\Column(length: 1, nullable: true)]
    private ?string $nextSlot = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?TournamentMatch $loserNextMatch = null;

    #[ORM\Column(length: 1, nullable: true)]
    private ?string $loserNextSlot = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['tournament_match:read'])]
    private ?int $groupNumber = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $sourceA = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $sourceB = null;

    #[ORM\Column(length: 20, enumType: MatchStatus::class)]
    #[Groups(['tournament_match:read'])]
    private MatchStatus $status = MatchStatus::Pending;

    /** @var Collection<int, GameMatch> */
    #[ORM\OneToMany(targetEntity: GameMatch::class, mappedBy: 'tournamentMatch')]
    #[ORM\OrderBy(['playedDate' => 'ASC', 'createdDate' => 'ASC'])]
    private Collection $games;

    public function __construct(Tournament $tournament, MatchStage $stage, int $round, int $position)
    {
        $this->tournament = $tournament;
        $this->stage = $stage;
        $this->round = $round;
        $this->position = $position;
        $this->games = new ArrayCollection();
        $tournament->addMatch($this);
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    public function getTournament(): Tournament
    {
        return $this->tournament;
    }

    public function getStage(): MatchStage
    {
        return $this->stage;
    }

    public function getRound(): int
    {
        return $this->round;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getTeamA(): ?TournamentTeam
    {
        return $this->teamA;
    }

    public function getTeamB(): ?TournamentTeam
    {
        return $this->teamB;
    }

    /**
     * Place une équipe dans l'emplacement « a » ou « b ».
     *
     * @param string $slot emplacement
     * @param TournamentTeam|null $team équipe, null pour vider
     * @return void
     */
    public function place(string $slot, ?TournamentTeam $team): void
    {
        if ('a' === $slot) {
            $this->teamA = $team;
        } else {
            $this->teamB = $team;
        }
        $this->refreshStatus();
    }

    /**
     * Adversaire d'une équipe dans la rencontre.
     *
     * @param TournamentTeam $team équipe
     * @return TournamentTeam|null
     */
    public function opponentOf(TournamentTeam $team): ?TournamentTeam
    {
        return $team === $this->teamA ? $this->teamB : $this->teamA;
    }

    public function getWinner(): ?TournamentTeam
    {
        return $this->winner;
    }

    public function setWinner(?TournamentTeam $winner): void
    {
        $this->winner = $winner;
        $this->refreshStatus();
    }

    /**
     * Perdant de la rencontre, une fois décidée.
     *
     * @return TournamentTeam|null
     */
    public function getLoser(): ?TournamentTeam
    {
        return null === $this->winner || $this->isBye() ? null : $this->opponentOf($this->winner);
    }

    public function getNextMatch(): ?TournamentMatch
    {
        return $this->nextMatch;
    }

    public function getNextSlot(): ?string
    {
        return $this->nextSlot;
    }

    public function feedWinnerTo(TournamentMatch $match, string $slot): void
    {
        $this->nextMatch = $match;
        $this->nextSlot = $slot;
    }

    public function getLoserNextMatch(): ?TournamentMatch
    {
        return $this->loserNextMatch;
    }

    public function getLoserNextSlot(): ?string
    {
        return $this->loserNextSlot;
    }

    public function feedLoserTo(TournamentMatch $match, string $slot): void
    {
        $this->loserNextMatch = $match;
        $this->loserNextSlot = $slot;
    }

    public function stopFeedingLoser(): void
    {
        $this->loserNextMatch = null;
        $this->loserNextSlot = null;
    }

    public function getStatus(): MatchStatus
    {
        return $this->status;
    }

    public function isBye(): bool
    {
        return MatchStatus::Bye === $this->status;
    }

    /**
     * Fait passer d'office l'équipe seule dans son emplacement ; sans équipe, l'exempt est réservé.
     *
     * @param TournamentTeam|null $team équipe exempte
     * @return void
     */
    public function markBye(?TournamentTeam $team): void
    {
        $this->teamA = $team;
        $this->teamB = null;
        $this->winner = $team;
        $this->status = MatchStatus::Bye;
    }

    public function getGroupNumber(): ?int
    {
        return $this->groupNumber;
    }

    public function setGroupNumber(?int $groupNumber): void
    {
        $this->groupNumber = $groupNumber;
    }

    /**
     * Origine d'un emplacement de phase finale, sous la forme « poule-rang ».
     *
     * @param string $slot emplacement a ou b
     * @return string|null
     */
    public function getSource(string $slot): ?string
    {
        return 'a' === $slot ? $this->sourceA : $this->sourceB;
    }

    public function setSource(string $slot, ?string $source): void
    {
        if ('a' === $slot) {
            $this->sourceA = $source;
        } else {
            $this->sourceB = $source;
        }
    }

    /**
     * Équipe placée dans un emplacement.
     *
     * @param string $slot emplacement a ou b
     * @return TournamentTeam|null
     */
    public function teamIn(string $slot): ?TournamentTeam
    {
        return 'a' === $slot ? $this->teamA : $this->teamB;
    }

    public function isReady(): bool
    {
        return null !== $this->teamA && null !== $this->teamB;
    }

    /**
     * Recalcule le statut d'après les équipes et le vainqueur.
     *
     * @return void
     */
    public function refreshStatus(): void
    {
        if ($this->isBye()) {
            return;
        }

        $this->status = match (true) {
            null !== $this->winner => MatchStatus::Played,
            $this->isReady() => MatchStatus::Ready,
            default => MatchStatus::Pending,
        };
    }

    /** @return Collection<int, GameMatch> */
    public function getGames(): Collection
    {
        return $this->games;
    }

    public function addGame(GameMatch $game): void
    {
        if (!$this->games->contains($game)) {
            $this->games->add($game);
        }
        $game->setTournamentMatch($this);
    }

    public function removeGame(GameMatch $game): void
    {
        $this->games->removeElement($game);
    }

    /**
     * Manches gagnées par une équipe.
     *
     * @param TournamentTeam|null $team équipe
     * @return int
     */
    public function winsOf(?TournamentTeam $team): int
    {
        if (null === $team) {
            return 0;
        }

        $wins = 0;
        foreach ($this->games as $game) {
            if ($team->isMadeOf($game->getWinners())) {
                ++$wins;
            }
        }

        return $wins;
    }
}
