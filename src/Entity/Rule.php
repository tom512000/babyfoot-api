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
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'rules')]
#[ORM\Entity(repositoryClass: RuleRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['rule:read']],
    denormalizationContext: ['groups' => ['rule:write']],
)]
class Rule
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['rule:read', 'regulation:read'])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['rule:read', 'rule:write', 'regulation:read'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['rule:read', 'rule:write', 'regulation:read'])]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    #[ORM\Column(name: 'is_allowed', type: 'boolean', options: ['default' => false])]
    #[Groups(['rule:read', 'rule:write', 'regulation:read'])]
    #[SerializedName('isAllowed')]
    private bool $allowed = false;

    #[ORM\Column]
    #[Groups(['rule:read'])]
    private DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups(['rule:read'])]
    private ?DateTime $editedDate = null;

    /** @var Collection<int, Regulation> */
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
        return $this->allowed;
    }

    public function setAllowed(bool $allowed): static
    {
        $this->allowed = $allowed;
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

    /** @return Collection<int, Regulation> */
    public function getRegulations(): Collection
    {
        return $this->regulations;
    }
}
