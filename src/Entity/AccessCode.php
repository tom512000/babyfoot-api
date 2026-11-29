<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\AccessCodeRepository;
use App\State\AccessCodeProcessor;
use DateTime;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'access_code')]
#[ORM\UniqueConstraint(name: 'uniq_access_code_code_hash', columns: ['code_hash'])]
#[ORM\Entity(repositoryClass: AccessCodeRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(
            normalizationContext: ['groups' => ['access_code:read', 'access_code:created']],
            processor: AccessCodeProcessor::class,
        ),
        new Patch(processor: AccessCodeProcessor::class),
        new Delete(),
    ],
    normalizationContext: ['groups' => ['access_code:read']],
    denormalizationContext: ['groups' => ['access_code:write']],
    order: ['createdDate' => 'DESC'],
    security: "is_granted('ROLE_ADMIN')",
)]
class AccessCode
{
    public const IDENTIFIER_PREFIX = 'access-code:';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(['access_code:read'])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['access_code:read', 'access_code:write'])]
    #[Assert\NotBlank(message: 'Donnez un libellé au code (ex. « Bureau Paris »).')]
    #[Assert\Length(max: 100)]
    private ?string $label = null;

    #[ORM\Column(length: 64)]
    private ?string $codeHash = null;

    #[Groups(['access_code:write', 'access_code:created'])]
    #[SerializedName('code')]
    #[Assert\Length(min: 6, max: 64, minMessage: 'Le code doit contenir au moins {{ limit }} caractères.')]
    #[Assert\Regex(pattern: '/^[A-Za-z0-9 -]+$/', message: 'Le code ne peut contenir que des lettres, des chiffres, des espaces et des tirets.')]
    private ?string $plainCode = null;

    #[ORM\Column]
    #[Groups(['access_code:read', 'access_code:write'])]
    private bool $active = true;

    #[ORM\Column(nullable: true)]
    #[Groups(['access_code:read', 'access_code:write'])]
    private ?DateTime $expiresAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['access_code:read'])]
    private ?DateTime $lastUsedAt = null;

    #[ORM\Column]
    #[Groups(['access_code:read'])]
    private DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups(['access_code:read'])]
    private ?DateTime $editedDate = null;

    public function __construct()
    {
        $this->createdDate = new DateTime();
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getCodeHash(): ?string
    {
        return $this->codeHash;
    }

    public function setCodeHash(string $codeHash): static
    {
        $this->codeHash = $codeHash;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getPlainCode(): ?string
    {
        return $this->plainCode;
    }

    public function setPlainCode(?string $plainCode): static
    {
        $this->plainCode = $plainCode;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getExpiresAt(): ?DateTime
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?DateTime $expiresAt): static
    {
        $this->expiresAt = $expiresAt;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function getLastUsedAt(): ?DateTime
    {
        return $this->lastUsedAt;
    }

    public function markUsed(DateTime $at): static
    {
        $this->lastUsedAt = $at;

        return $this;
    }

    /**
     * Indique si le code permet de se connecter.
     *
     * @param DateTimeInterface $now instant de référence
     * @return bool
     */
    public function isUsable(DateTimeInterface $now): bool
    {
        return $this->active && (null === $this->expiresAt || $this->expiresAt > $now);
    }

    public function getCreatedDate(): DateTime
    {
        return $this->createdDate;
    }

    public function getEditedDate(): ?DateTime
    {
        return $this->editedDate;
    }
}
