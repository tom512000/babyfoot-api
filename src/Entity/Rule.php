<?php

namespace App\Entity;

use App\Repository\RuleRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RuleRepository::class)]
class Rule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups([
        'regulation:getAll',
        'regulation:get',
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?Uuid $id;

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

    #[ORM\Column]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    private ?DateTime $editedDate = null;

    /**
     * @var Collection<int, Regulation>
     */
    #[ORM\ManyToMany(targetEntity: Regulation::class, mappedBy: 'rules')]
    private Collection $regulations;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdDate = new DateTime();
        $this->regulations = new ArrayCollection();
    }

    public function getId(): ?Uuid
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
