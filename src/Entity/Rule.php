<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\RuleRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'rules')]
#[ORM\Entity(repositoryClass: RuleRepository::class)]
#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/rules',
        normalizationContext: ['groups' => ['rule:getAll']],
    ),
    new Get(
        uriTemplate: '/rules/{id}',
        normalizationContext: ['groups' => ['rule:get']],
    ),
    new Post(
        uriTemplate: '/rules',
        denormalizationContext: ['groups' => ['rule:post']],
    ),
    new Patch(
        uriTemplate: '/rules/{id}',
        denormalizationContext: ['groups' => ['rule:patch']],
    ),
    new Delete(
        uriTemplate: '/rules/{id}',
        normalizationContext: ['groups' => ['rule:delete']],
    ),
])]
class Rule
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'rule:getAll',
        'rule:get',
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'rule:getAll',
        'rule:get',
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'rule:getAll',
        'rule:get',
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $description = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    #[Groups([
        'rule:getAll',
        'rule:get',
    ])]
    private bool $isAllowed = false;

    #[ORM\Column]
    #[Groups([
        'rule:getAll',
        'rule:get',
    ])]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'rule:getAll',
        'rule:get',
    ])]
    private ?DateTime $editedDate = null;

    /**
     * @var Collection<int, Regulation>
     */
    #[ORM\ManyToMany(targetEntity: Regulation::class, mappedBy: 'rules')]
    private Collection $regulations;

    public function __construct()
    {
        $this->createdDate = new DateTime();
        $this->regulations = new ArrayCollection();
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

    public function isAllowed(): bool
    {
        return $this->isAllowed;
    }

    public function setIsAllowed(bool $isAllowed): static
    {
        $this->isAllowed = $isAllowed;
        $this->editedDate = new DateTime();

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
     * @return Collection<int, Regulation>
     */
    public function getRegulations(): Collection
    {
        return $this->regulations;
    }

    public function addRegulation(Regulation $regulation): static
    {
        if (!$this->regulations->contains($regulation)) {
            $this->regulations->add($regulation);
            $regulation->addRule($this);
        }

        return $this;
    }

    public function removeRegulation(Regulation $regulation): static
    {
        if ($this->regulations->removeElement($regulation)) {
            $regulation->removeRule($this);
        }

        return $this;
    }
}
