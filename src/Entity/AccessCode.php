<?php

namespace App\Entity;

use App\Repository\AccessCodeRepository;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Table(name: 'access_code')]
#[ORM\Entity(repositoryClass: AccessCodeRepository::class)]
class AccessCode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    private ?Uuid $id;

    #[ORM\Column(length: 20, unique: true)]
    private ?string $code = null;

    #[ORM\Column]
    private ?bool $active = false;

    #[ORM\Column]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    private ?DateTime $editedDate = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdDate = new DateTime();
    }

    public function getId(): ?Uuid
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
