<?php

namespace App\Entity;

use App\Repository\RegulationRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RegulationRepository::class)]
class Regulation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?Uuid $id;

    #[ORM\Column(length: 255)]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
    ])]
    private ?string $description = null;

    /**
     * @var Collection<int, Rule>
     */
    #[ORM\ManyToMany(targetEntity: Rule::class, inversedBy: 'regulations')]
    #[Groups([
        'game_match:getAll',
        'game_match:get',
    ])]
    private Collection $rules;

    #[ORM\Column]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    private ?DateTime $editedDate = null;

    /**
     * @var Collection<int, GameMatch>
     */
    #[ORM\OneToMany(targetEntity: GameMatch::class, mappedBy: 'regulation')]
    private Collection $gameMatches;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdDate = new DateTime();
        $this->rules = new ArrayCollection();
        $this->gameMatches = new ArrayCollection();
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
