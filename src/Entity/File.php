<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Controller\FileUploadController;
use App\Repository\FileRepository;
use DateTime;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\HttpFoundation\File\File as UploadedFile;

#[ORM\Table(name: 'files')]
#[ORM\Entity(repositoryClass: FileRepository::class)]
#[Vich\Uploadable]
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/files',
            normalizationContext: ['groups' => ['file:getAll']],
        ),
        new Get(
            uriTemplate: '/files/{id}',
            normalizationContext: ['groups' => ['file:get']],
        ),
        new Post(
            uriTemplate: '/files',
            controller: FileUploadController::class,
            validationContext: ['groups' => ['file:post']],
            deserialize: false,
            extraProperties: [
                'openapi' => [
                    'requestBody' => [
                        'content' => [
                            'multipart/form-data' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'file' => ['type' => 'string', 'format' => 'binary'],
                                        'name' => ['type' => 'string'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ),
        new Patch(
            uriTemplate: '/files/{id}',
            denormalizationContext: ['groups' => ['file:patch']],
        ),
        new Delete(
            uriTemplate: '/files/{id}',
            normalizationContext: ['groups' => ['file:delete']],
        ),
    ],
    inputFormats: [
        'multipart' => ['multipart/form-data']
    ],
)]
class File
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups([
        'file:get',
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
        'file:get',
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
        'file:get',
        'player:getAll',
        'player:get',
        'game_match_mode:getAll',
        'game_match_mode:get',
        'rank:getAll',
        'rank:get',
    ])]
    private ?string $filePath = null;

    #[Vich\UploadableField(mapping: 'files', fileNameProperty: 'filePath')]
    #[Groups(['file:post'])]
    private ?UploadedFile $file = null;

    #[ORM\Column]
    #[Groups([
        'file:get',
    ])]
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

    public function setFile(?UploadedFile $file = null): void
    {
        $this->file = $file;
    }

    public function getFile(): ?UploadedFile
    {
        return $this->file;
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
