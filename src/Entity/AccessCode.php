<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\AccessCodeRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'access_code')]
#[ORM\Entity(repositoryClass: AccessCodeRepository::class)]
#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/access_codes',
        normalizationContext: ['groups' => ['access_code:getAll']],
    ),
    new Get(
        uriTemplate: '/access_codes/{id}',
        normalizationContext: ['groups' => ['access_code:get']],
    ),
    new Post(
        uriTemplate: '/access_codes',
        denormalizationContext: ['groups' => ['access_code:post']],
    ),
    new Patch(
        uriTemplate: '/access_codes/{id}',
        denormalizationContext: ['groups' => ['access_code:patch']],
    ),
    new Delete(
        uriTemplate: '/access_codes/{id}',
        normalizationContext: ['groups' => ['access_code:delete']],
    ),
])]
class AccessCode
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'access_code:getAll',
        'access_code:get',
    ])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 20, unique: true)]
    #[Groups([
        'access_code:getAll',
        'access_code:get',
    ])]
    private ?string $code = null;

    #[ORM\Column]
    #[Groups([
        'access_code:getAll',
        'access_code:get',
    ])]
    private ?bool $active = false;

    #[ORM\Column]
    #[Groups([
        'access_code:getAll',
    ])]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'access_code:getAll',
    ])]
    private ?DateTime $editedDate = null;

    public function __construct()
    {
        $this->createdDate = new DateTime();
    }

    public function getId(): ?UuidInterface
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;
        $this->editedDate = new DateTime();

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;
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
}
