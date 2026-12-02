<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\TournamentTeamRepository;
use App\State\TournamentTeamProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Table(name: 'tournament_teams')]
#[ORM\Entity(repositoryClass: TournamentTeamRepository::class)]
#[ApiResource(
    operations: [
        new Get(),
        new Post(security: "is_granted('ROLE_ADMIN')", processor: TournamentTeamProcessor::class),
        new Patch(security: "is_granted('ROLE_ADMIN')", processor: TournamentTeamProcessor::class),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: TournamentTeamProcessor::class),
    ],
    normalizationContext: ['groups' => ['team:read']],
    denormalizationContext: ['groups' => ['team:write']],
)]
class TournamentTeam
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['team:read', 'tournament:read'])]
    private ?UuidInterface $id = null;

    #[ORM\ManyToOne(inversedBy: 'teams')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['team:read', 'team:write'])]
    #[Assert\NotNull(message: 'Le tournoi est obligatoire.')]
    private ?Tournament $tournament = null;

    #[ORM\Column(length: 120)]
    #[Groups(['team:read', 'team:write', 'tournament:read'])]
    #[Assert\Length(max: 120, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.')]
    private string $name = '';

    /** @var Collection<int, Player> */
    #[ORM\ManyToMany(targetEntity: Player::class)]
    #[ORM\JoinTable(name: 'tournament_team_players')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(onDelete: 'CASCADE')]
    #[Groups(['team:read', 'team:write'])]
    private Collection $players;

    #[ORM\Column(nullable: true)]
    #[Groups(['team:read', 'tournament:read'])]
    private ?int $seed = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['team:read'])]
    private ?int $groupNumber = null;

    public function __construct()
    {
        $this->players = new ArrayCollection();
    }

    /**
     * Vérifie la taille de l'équipe, les joueurs archivés et les joueurs déjà engagés.
     *
     * @param ExecutionContextInterface $context contexte de validation
     * @return void
     */
    #[Assert\Callback]
    public function validatePlayers(ExecutionContextInterface $context): void
    {
        $mode = $this->tournament?->getMode();
        if (null === $mode) {
            return;
        }

        $size = (int) $mode->getTeamPlayerNumber();
        if ($this->players->count() !== $size) {
            $context->buildViolation('Une équipe compte {{ size }} joueur(s) en mode « {{ mode }} ».')
                ->setParameter('{{ size }}', (string) $size)
                ->setParameter('{{ mode }}', (string) $mode->getName())
                ->atPath('players')
                ->addViolation();
        }

        foreach ($this->players as $player) {
            if ($player->isArchived()) {
                $context->buildViolation('{{ player }} est archivé et ne peut pas participer.')
                    ->setParameter('{{ player }}', $player->displayName())
                    ->atPath('players')
                    ->addViolation();
            }

            foreach ($this->tournament->getTeams() as $team) {
                if ($team !== $this && $team->getPlayers()->contains($player)) {
                    $context->buildViolation('{{ player }} joue déjà dans l\'équipe « {{ team }} ».')
                        ->setParameter('{{ player }}', $player->displayName())
                        ->setParameter('{{ team }}', $team->getName())
                        ->atPath('players')
                        ->addViolation();
                }
            }
        }
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    public function getTournament(): ?Tournament
    {
        return $this->tournament;
    }

    public function setTournament(?Tournament $tournament): static
    {
        $this->tournament = $tournament;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = trim((string) $name);

        return $this;
    }

    /**
     * Nom par défaut : pseudos des joueurs.
     *
     * @return string
     */
    public function defaultName(): string
    {
        return implode(' & ', array_map(static fn (Player $player): string => (string) $player->getNickname(), $this->players->toArray()));
    }

    /** @return Collection<int, Player> */
    public function getPlayers(): Collection
    {
        return $this->players;
    }

    public function addPlayer(Player $player): static
    {
        if (!$this->players->contains($player)) {
            $this->players->add($player);
        }

        return $this;
    }

    public function removePlayer(Player $player): static
    {
        $this->players->removeElement($player);

        return $this;
    }

    /**
     * Indique si l'équipe est composée exactement de ces joueurs.
     *
     * @param iterable<Player> $players joueurs à comparer
     * @return bool
     */
    public function isMadeOf(iterable $players): bool
    {
        $ids = static function (iterable $list): array {
            $result = [];
            foreach ($list as $player) {
                $result[] = (string) $player->getId();
            }
            sort($result);

            return $result;
        };

        return $ids($this->players) === $ids($players);
    }

    public function getSeed(): ?int
    {
        return $this->seed;
    }

    public function setSeed(?int $seed): static
    {
        $this->seed = $seed;

        return $this;
    }

    public function getGroupNumber(): ?int
    {
        return $this->groupNumber;
    }

    public function setGroupNumber(?int $groupNumber): static
    {
        $this->groupNumber = $groupNumber;

        return $this;
    }
}
