<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\RegulationRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'regulations')]
#[ORM\Entity(repositoryClass: RegulationRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['regulation:read']],
    denormalizationContext: ['groups' => ['regulation:write']],
)]
class Regulation
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['regulation:read', 'game_match:read', 'tournament:read'])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['regulation:read', 'regulation:write', 'game_match:read', 'tournament:read'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['regulation:read', 'regulation:write'])]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    /** @var Collection<int, Rule> */
    #[ORM\ManyToMany(targetEntity: Rule::class, inversedBy: 'regulations')]
    #[Groups(['regulation:read', 'regulation:write'])]
    private Collection $rules;

    #[ORM\Column]
    #[Groups(['regulation:read'])]
    private DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups(['regulation:read'])]
    private ?DateTime $editedDate = null;

    /** @var Collection<int, GameMatch> */
    #[ORM\OneToMany(targetEntity: GameMatch::class, mappedBy: 'regulation')]
    private Collection $gameMatches;

    public function __construct()
    {
        $this->createdDate = new DateTime();
        $this->rules = new ArrayCollection();
        $this->gameMatches = new ArrayCollection();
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

    /** @return Collection<int, Rule> */
    public function getRules(): Collection
    {
        return $this->rules;
    }

    public function addRule(Rule $rule): static
    {
        if (!$this->rules->contains($rule)) {
            $this->rules->add($rule);
            $this->editedDate = new DateTime();
        }

        return $this;
    }

    public function removeRule(Rule $rule): static
    {
        if ($this->rules->removeElement($rule)) {
            $this->editedDate = new DateTime();
        }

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

    /** @return Collection<int, GameMatch> */
    public function getGameMatches(): Collection
    {
        return $this->gameMatches;
    }
}
