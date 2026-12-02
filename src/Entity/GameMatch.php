<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Filter\PlayerMatchFilter;
use App\Filter\TournamentMatchFilter;
use App\Repository\GameMatchRepository;
use App\State\GameMatchProcessor;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Table(name: 'game_matches')]
#[ORM\Entity(repositoryClass: GameMatchRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            parameters: [
                'mode' => new QueryParameter(
                    schema: ['type' => 'string', 'format' => 'uuid'],
                    filter: new ExactFilter(),
                    property: 'mode',
                    description: 'Matchs d\'un mode (UUID).',
                    constraints: [new Assert\Uuid()],
                ),
                'player' => new QueryParameter(
                    schema: ['type' => 'string', 'format' => 'uuid'],
                    filter: new PlayerMatchFilter(),
                    description: 'Matchs d\'un joueur, gagnant ou perdant (UUID).',
                    constraints: [new Assert\Uuid()],
                ),
                'tournament' => new QueryParameter(
                    schema: ['type' => 'string', 'format' => 'uuid'],
                    filter: new TournamentMatchFilter(),
                    description: 'Manches d\'un tournoi (UUID).',
                    constraints: [new Assert\Uuid()],
                ),
            ],
        ),
        new Get(),
        new Post(security: "is_granted('ROLE_MEMBER')", processor: GameMatchProcessor::class),
        new Patch(security: "is_granted('ROLE_ADMIN')", processor: GameMatchProcessor::class),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: GameMatchProcessor::class),
    ],
    normalizationContext: ['groups' => ['game_match:read']],
    denormalizationContext: ['groups' => ['game_match:write']],
    order: ['playedDate' => 'DESC', 'createdDate' => 'DESC'],
)]
class GameMatch
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['game_match:read'])]
    private ?UuidInterface $id = null;

    /** @var Collection<int, Player> */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'winGameMatches')]
    #[ORM\JoinTable(name: 'game_match_player_winner')]
    #[Groups(['game_match:read', 'game_match:write'])]
    private Collection $winners;

    /** @var Collection<int, Player> */
    #[ORM\ManyToMany(targetEntity: Player::class, inversedBy: 'loseGameMatches')]
    #[ORM\JoinTable(name: 'game_match_player_loser')]
    #[Groups(['game_match:read', 'game_match:write'])]
    private Collection $losers;

    #[ORM\Column]
    #[Groups(['game_match:read', 'game_match:write'])]
    #[Assert\NotNull(message: 'Le score des gagnants est obligatoire.')]
    #[Assert\Range(min: 1, max: 99)]
    private ?int $scoreWinners = null;

    #[ORM\Column]
    #[Groups(['game_match:read', 'game_match:write'])]
    #[Assert\NotNull(message: 'Le score des perdants est obligatoire.')]
    #[Assert\Range(min: 0, max: 99)]
    private ?int $scoreLosers = null;

    #[ORM\Column]
    #[Groups(['game_match:read', 'game_match:write'])]
    #[Assert\NotNull]
    #[Assert\LessThanOrEqual(value: '+10 minutes', message: 'Un match ne peut pas être daté dans le futur.')]
    private ?DateTime $playedDate;

    #[ORM\ManyToOne(inversedBy: 'gameMatches')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['game_match:read', 'game_match:write'])]
    #[Assert\NotNull(message: 'Le mode de jeu est obligatoire.')]
    private ?GameMatchMode $mode = null;

    #[ORM\ManyToOne(inversedBy: 'gameMatches')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['game_match:read', 'game_match:write'])]
    private ?Regulation $regulation = null;

    #[ORM\ManyToOne(inversedBy: 'games')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[Groups(['game_match:read'])]
    private ?TournamentMatch $tournamentMatch = null;

    #[ORM\Column]
    #[Groups(['game_match:read'])]
    private DateTime $createdDate;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['game_match:read'])]
    private ?string $createdBy = null;

    public function __construct()
    {
        $this->winners = new ArrayCollection();
        $this->losers = new ArrayCollection();
        $this->playedDate = new DateTime();
        $this->createdDate = new DateTime();
    }

    /**
     * Vérifie le score, la taille des équipes, les doublons et les joueurs archivés.
     *
     * @param ExecutionContextInterface $context contexte de validation
     * @return void
     */
    #[Assert\Callback]
    public function validateTeams(ExecutionContextInterface $context): void
    {
        if (null !== $this->scoreWinners && null !== $this->scoreLosers && $this->scoreWinners <= $this->scoreLosers) {
            $context->buildViolation('Le score des gagnants doit être strictement supérieur à celui des perdants.')
                ->atPath('scoreWinners')
                ->addViolation();
        }

        if (null === $this->mode) {
            return;
        }

        $teamSize = $this->mode->getTeamPlayerNumber();
        foreach (['winners' => $this->winners, 'losers' => $this->losers] as $path => $team) {
            if ($team->count() !== $teamSize) {
                $context->buildViolation('Chaque équipe doit compter {{ size }} joueur(s) en mode « {{ mode }} ».')
                    ->setParameter('{{ size }}', (string) $teamSize)
                    ->setParameter('{{ mode }}', (string) $this->mode->getName())
                    ->atPath($path)
                    ->addViolation();
            }
        }

        foreach ($this->winners as $winner) {
            if ($this->losers->contains($winner)) {
                $context->buildViolation('{{ player }} ne peut pas jouer dans les deux équipes.')
                    ->setParameter('{{ player }}', $winner->displayName())
                    ->atPath('losers')
                    ->addViolation();
            }
        }

        if (null === $this->id) {
            foreach ([...$this->winners, ...$this->losers] as $player) {
                if ($player->isArchived()) {
                    $context->buildViolation('{{ player }} est archivé et ne peut plus jouer.')
                        ->setParameter('{{ player }}', $player->displayName())
                        ->atPath('winners')
                        ->addViolation();
                }
            }
        }
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    /** @return Collection<int, Player> */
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

    /** @return Collection<int, Player> */
    public function getLosers(): Collection
    {
        return $this->losers;
    }

    public function addLoser(Player $loser): static
    {
        if (!$this->losers->contains($loser)) {
            $this->losers->add($loser);
        }

        return $this;
    }

    public function removeLoser(Player $loser): static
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

    public function getScoreLosers(): ?int
    {
        return $this->scoreLosers;
    }

    public function setScoreLosers(int $scoreLosers): static
    {
        $this->scoreLosers = $scoreLosers;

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

    public function getTournamentMatch(): ?TournamentMatch
    {
        return $this->tournamentMatch;
    }

    public function setTournamentMatch(?TournamentMatch $tournamentMatch): static
    {
        $this->tournamentMatch = $tournamentMatch;

        return $this;
    }

    public function getCreatedDate(): DateTime
    {
        return $this->createdDate;
    }

    public function getCreatedBy(): ?string
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?string $createdBy): static
    {
        $this->createdBy = null === $createdBy ? null : mb_substr($createdBy, 0, 100);

        return $this;
    }
}
