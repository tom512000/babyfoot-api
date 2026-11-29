<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\RankRepository;
use App\State\RankProcessor;
use App\Validator\NoOverlappingRank;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'ranks')]
#[ORM\Entity(repositoryClass: RankRepository::class)]
#[NoOverlappingRank]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: "is_granted('ROLE_ADMIN')", processor: RankProcessor::class),
        new Patch(security: "is_granted('ROLE_ADMIN')", processor: RankProcessor::class),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: RankProcessor::class),
    ],
    normalizationContext: ['groups' => ['rank:read']],
    denormalizationContext: ['groups' => ['rank:write']],
    order: ['minPoints' => 'ASC'],
)]
class Rank
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['rank:read', 'player:item'])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['rank:read', 'rank:write', 'player:item'])]
    #[Assert\NotBlank(message: 'Le nom du rang est obligatoire.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['rank:read', 'rank:write'])]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    #[ORM\OneToOne(inversedBy: 'rank', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['rank:read', 'player:item'])]
    private ?File $image = null;

    #[ORM\Column]
    #[Groups(['rank:read', 'rank:write', 'player:item'])]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    private ?int $minPoints = null;

    #[ORM\Column]
    #[Groups(['rank:read', 'rank:write', 'player:item'])]
    #[Assert\NotNull]
    #[Assert\GreaterThanOrEqual(propertyPath: 'minPoints', message: 'maxPoints doit être supérieur ou égal à minPoints.')]
    private ?int $maxPoints = null;

    #[ORM\Column]
    #[Groups(['rank:read'])]
    private DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups(['rank:read'])]
    private ?DateTime $editedDate = null;

    /** @var Collection<int, PlayerStats> */
    #[ORM\OneToMany(targetEntity: PlayerStats::class, mappedBy: 'rank')]
    private Collection $playerStats;

    public function __construct()
    {
        $this->createdDate = new DateTime();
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
        $this->name = trim($name);
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getImage(): ?File
    {
        return $this->image;
    }

    public function setImage(?File $image): static
    {
        $this->image = $image;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getMinPoints(): ?int
    {
        return $this->minPoints;
    }

    public function setMinPoints(int $minPoints): static
    {
        $this->minPoints = $minPoints;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getMaxPoints(): ?int
    {
        return $this->maxPoints;
    }

    public function setMaxPoints(int $maxPoints): static
    {
        $this->maxPoints = $maxPoints;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getCreatedDate(): DateTime
    {
        return $this->createdDate;
    }

    public function getEditedDate(): ?DateTime
    {
        return $this->editedDate;
    }

    /** @return Collection<int, PlayerStats> */
    public function getPlayerStats(): Collection
    {
        return $this->playerStats;
    }
}
