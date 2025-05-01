<?php

namespace App\Entity;

use App\Repository\RankRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RankRepository::class)]
class Rank
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups([
        'player:get',
    ])]
    private ?Uuid $id;

    #[ORM\Column(length: 255)]
    #[Groups([
        'player:get',
    ])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'player:get',
    ])]
    private ?string $description = null;

    #[ORM\OneToOne(inversedBy: 'rank', cascade: ['persist', 'remove'])]
    #[Groups([
        'player:get',
    ])]
    private ?File $image = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
    ])]
    private ?int $minPoints = null;

    #[ORM\Column]
    #[Groups([
        'player:get',
    ])]
    private ?int $maxPoints = null;

    #[ORM\Column]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    private ?DateTime $editedDate = null;

    /**
     * @var Collection<int, PlayerStats>
     */
    #[ORM\OneToMany(targetEntity: PlayerStats::class, mappedBy: 'rank')]
    private Collection $playerStats;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdDate = new DateTime();
        $this->playerStats = new ArrayCollection();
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
     * @return Collection<int, PlayerStats>
     */
    public function getPlayerStats(): Collection
    {
        return $this->playerStats;
    }

    public function addPlayerStat(PlayerStats $playerStat): static
    {
        if (!$this->playerStats->contains($playerStat)) {
            $this->playerStats->add($playerStat);
            $playerStat->setRank($this);
        }

        return $this;
    }

    public function removePlayerStat(PlayerStats $playerStat): static
    {
        if ($this->playerStats->removeElement($playerStat)) {
            // set the owning side to null (unless already changed)
            if ($playerStat->getRank() === $this) {
                $playerStat->setRank(null);
            }
        }

        return $this;
    }
}
