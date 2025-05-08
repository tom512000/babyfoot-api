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
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'regulations')]
#[ORM\Entity(repositoryClass: RegulationRepository::class)]
#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/regulations',
        normalizationContext: ['groups' => ['regulation:getAll']],
    ),
    new Get(
        uriTemplate: '/regulations/{id}',
        normalizationContext: ['groups' => ['regulation:get']],
    ),
    new Post(
        uriTemplate: '/regulations',
        denormalizationContext: ['groups' => ['regulation:post']],
    ),
    new Patch(
        uriTemplate: '/regulations/{id}',
        denormalizationContext: ['groups' => ['regulation:patch']],
    ),
    new Delete(
        uriTemplate: '/regulations/{id}',
        normalizationContext: ['groups' => ['regulation:delete']],
    ),
])]
class Regulation
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $description = null;

    /**
     * @var Collection<int, Rule>
     */
    #[ORM\ManyToMany(targetEntity: Rule::class, inversedBy: 'regulations')]
    #[Groups([
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private Collection $rules;

    #[ORM\Column]
    #[Groups([
        'regulation:getAll',
        'regulation:get',
    ])]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'regulation:getAll',
        'regulation:get',
    ])]
    private ?DateTime $editedDate = null;

    /**
     * @var Collection<int, GameMatch>
     */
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

    /**
     * @return Collection<int, Rule>
     */
    public function getRules(): Collection
    {
        return $this->rules;
    }

    public function addRule(Rule $rule): static
    {
        if (!$this->rules->contains($rule)) {
            $this->rules->add($rule);
        }

        return $this;
    }

    public function removeRule(Rule $rule): static
    {
        $this->rules->removeElement($rule);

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

    public function getEditedDate(): ?DateTime
    {
        return $this->editedDate;
    }

    public function setEditedDate(?DateTime $editedDate): static
    {
        $this->editedDate = $editedDate;

        return $this;
    }

    /**
     * @return Collection<int, GameMatch>
     */
    public function getGameMatches(): Collection
    {
        return $this->gameMatches;
    }

    public function addGameMatch(GameMatch $gameMatch): static
    {
        if (!$this->gameMatches->contains($gameMatch)) {
            $this->gameMatches->add($gameMatch);
            $gameMatch->setRegulation($this);
        }

        return $this;
    }

    public function removeGameMatch(GameMatch $gameMatch): static
    {
        if ($this->gameMatches->removeElement($gameMatch)) {
            // set the owning side to null (unless already changed)
            if ($gameMatch->getRegulation() === $this) {
                $gameMatch->setRegulation(null);
            }
        }

        return $this;
    }
}
