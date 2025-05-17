<?php

namespace App\Entity;

use App\Repository\FileRepository;
use DateTime;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Table(name: 'files')]
#[ORM\Entity(repositoryClass: FileRepository::class)]
class File
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match_mode:getAll',
        'game_match_mode:get',
        'rank:getAll',
        'rank:get',
    ])]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match_mode:getAll',
        'game_match_mode:get',
        'rank:getAll',
        'rank:get',
    ])]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups([
        'player:getAll',
        'player:get',
        'game_match_mode:getAll',
        'game_match_mode:get',
        'rank:getAll',
        'rank:get',
    ])]
    private ?string $filePath = null;

    #[ORM\Column]
    private ?DateTime $createdDate;

    #[ORM\OneToOne(mappedBy: 'avatar', cascade: ['persist', 'remove'])]
    private ?Player $player = null;

    #[ORM\OneToOne(mappedBy: 'image', cascade: ['persist', 'remove'])]
    private ?GameMatchMode $gameMatchMode = null;

    #[ORM\OneToOne(mappedBy: 'image', cascade: ['persist', 'remove'])]
    private ?Rank $rank = null;

    public function __construct()
    {
        $this->createdDate = new DateTime();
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

        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(string $filePath): static
    {
        $this->filePath = $filePath;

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

    public function getPlayer(): ?Player
    {
        return $this->player;
    }

    public function setPlayer(?Player $player): static
    {
        // unset the owning side of the relation if necessary
        if ($player === null && $this->player !== null) {
            $this->player->setAvatar(null);
        }

        // set the owning side of the relation if necessary
        if ($player !== null && $player->getAvatar() !== $this) {
            $player->setAvatar($this);
        }

        $this->player = $player;

        return $this;
    }

    public function getGameMatchMode(): ?GameMatchMode
    {
        return $this->gameMatchMode;
    }

    public function setGameMatchMode(?GameMatchMode $gameMatchMode): static
    {
        // unset the owning side of the relation if necessary
        if ($gameMatchMode === null && $this->gameMatchMode !== null) {
            $this->gameMatchMode->setImage(null);
        }

        // set the owning side of the relation if necessary
        if ($gameMatchMode !== null && $gameMatchMode->getImage() !== $this) {
            $gameMatchMode->setImage($this);
        }

        $this->gameMatchMode = $gameMatchMode;

        return $this;
    }

    public function getRank(): ?Rank
    {
        return $this->rank;
    }

    public function setRank(?Rank $rank): static
    {
        // unset the owning side of the relation if necessary
        if ($rank === null && $this->rank !== null) {
            $this->rank->setImage(null);
        }

        // set the owning side of the relation if necessary
        if ($rank !== null && $rank->getImage() !== $this) {
            $rank->setImage($this);
        }

        $this->rank = $rank;

        return $this;
    }
}
