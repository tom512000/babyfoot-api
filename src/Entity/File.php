<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Controller\FileUploadController;
use App\Repository\FileRepository;
use ArrayObject;
use DateTime;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Table(name: 'files')]
#[ORM\Entity(repositoryClass: FileRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(),
        new Post(
            inputFormats: ['multipart' => ['multipart/form-data']],
            controller: FileUploadController::class,
            openapi: new OpenApiOperation(
                summary: 'Téléverse une image et l\'associe à un joueur (membre), un mode ou un rang (admin).',
                description: 'Une seule cible parmi player, mode ou rank. L\'ancienne image de la cible est supprimée. PNG, JPEG ou WebP, 2 Mo maximum.',
                requestBody: new RequestBody(
                    content: new ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'required' => ['file'],
                                'properties' => [
                                    'file' => ['type' => 'string', 'format' => 'binary'],
                                    'name' => ['type' => 'string'],
                                    'player' => ['type' => 'string', 'description' => 'IRI ou UUID du joueur'],
                                    'mode' => ['type' => 'string', 'description' => 'IRI ou UUID du mode (admin)'],
                                    'rank' => ['type' => 'string', 'description' => 'IRI ou UUID du rang (admin)'],
                                ],
                            ],
                        ],
                    ]),
                ),
            ),
            security: "is_granted('ROLE_MEMBER')",
            validate: false,
            write: false,
            deserialize: false,
        ),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['file:read']],
)]
class File
{
    public const URI_PREFIX = '/uploads/files/';

    private const EMBEDDED = ['file:read', 'player:read', 'game_match:read', 'mode:read', 'rank:read', 'player:item'];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[Groups(self::EMBEDDED)]
    private ?UuidInterface $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(self::EMBEDDED)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(self::EMBEDDED)]
    private ?string $filePath = null;

    #[ORM\Column]
    #[Groups(['file:read'])]
    private DateTime $createdDate;

    #[ORM\OneToOne(mappedBy: 'avatar')]
    private ?Player $player = null;

    #[ORM\OneToOne(mappedBy: 'image')]
    private ?GameMatchMode $gameMatchMode = null;

    #[ORM\OneToOne(mappedBy: 'image')]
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

    public function getCreatedDate(): DateTime
    {
        return $this->createdDate;
    }

    public function getPlayer(): ?Player
    {
        return $this->player;
    }

    public function getGameMatchMode(): ?GameMatchMode
    {
        return $this->gameMatchMode;
    }

    public function getRank(): ?Rank
    {
        return $this->rank;
    }
}
