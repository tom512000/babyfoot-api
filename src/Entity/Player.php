<?php

namespace App\Entity;

use App\Repository\PlayerRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: PlayerRepository::class)]
class Player
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'uuid', unique: true)]
    private ?Uuid $id;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $firstName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nickname = null;

    #[ORM\OneToOne(inversedBy: 'player', cascade: ['persist', 'remove'])]
    private ?File $avatar = null;

    #[ORM\Column]
    private ?DateTime $createdDate;

    #[ORM\Column(nullable: true)]
    private ?DateTime $editedTime = null;

    /**
     * @var Collection<int, GameMatch>
     */
    #[ORM\ManyToMany(targetEntity: GameMatch::class, mappedBy: 'winners')]
    private Collection $winGameMatches;

    /**
     * @var Collection<int, GameMatch>
     */
    #[ORM\ManyToMany(targetEntity: GameMatch::class, mappedBy: 'loosers')]
    private Collection $looseGameMatches;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdDate = new DateTime();
        $this->winGameMatches = new ArrayCollection();
        $this->looseGameMatches = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName;
        $this->editedTime = new DateTime();

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName;
        $this->editedTime = new DateTime();

        return $this;
    }

    public function getNickname(): ?string
    {
        return $this->nickname;
    }

    public function setNickname(?string $nickname): static
    {
        $this->nickname = $nickname;
        $this->editedTime = new DateTime();

        return $this;
    }

    public function getAvatar(): ?File
    {
        return $this->avatar;
    }

    public function setAvatar(?File $avatar): static
    {
        $this->avatar = $avatar;
        $this->editedTime = new DateTime();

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

    public function getEditedTime(): ?DateTime
    {
        return $this->editedTime;
    }

    public function setEditedTime(?DateTime $editedTime): static
    {
        $this->editedTime = $editedTime;

        return $this;
    }

    /**
     * @return Collection<int, GameMatch>
     */
    public function getWinGameMatches(): Collection
    {
        return $this->winGameMatches;
    }

    public function addWinGameMatch(GameMatch $winGameMatch): static
    {
        if (!$this->winGameMatches->contains($winGameMatch)) {
            $this->winGameMatches->add($winGameMatch);
            $winGameMatch->addWinner($this);
        }

        return $this;
    }

    public function removeWinGameMatch(GameMatch $winGameMatch): static
    {
        if ($this->winGameMatches->removeElement($winGameMatch)) {
            $winGameMatch->removeWinner($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, GameMatch>
     */
    public function getLooseGameMatches(): Collection
    {
        return $this->looseGameMatches;
    }

    public function addLooseGameMatch(GameMatch $looseGameMatch): static
    {
        if (!$this->looseGameMatches->contains($looseGameMatch)) {
            $this->looseGameMatches->add($looseGameMatch);
            $looseGameMatch->addLooser($this);
        }

        return $this;
    }

    public function removeLooseGameMatch(GameMatch $looseGameMatch): static
    {
        if ($this->looseGameMatches->removeElement($looseGameMatch)) {
            $looseGameMatch->removeLooser($this);
        }

        return $this;
    }
}
