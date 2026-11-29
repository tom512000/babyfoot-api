<?php

namespace App\Controller;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Entity\File;
use App\Entity\GameMatchMode;
use App\Entity\Player;
use App\Entity\Rank;
use App\Security\CurrentActor;
use Doctrine\ORM\EntityManagerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Throwable;

#[AsController]
#[IsGranted('ROLE_MEMBER')]
final class FileUploadController
{
    private const EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    private const TARGETS = [
        'player' => Player::class,
        'mode' => GameMatchMode::class,
        'gameMatchMode' => GameMatchMode::class,
        'rank' => Rank::class,
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly IriConverterInterface $iriConverter,
        private readonly CurrentActor $actor,
        private readonly SerializerInterface $serializer,
        #[Autowire('%app.upload_dir%')] private readonly string $uploadDir,
    ) {
    }

    /**
     * Téléverse une image et remplace celle de la cible.
     *
     * @param Request $request multipart : file, name, et player, mode ou rank
     * @return JsonResponse fichier créé
     */
    public function __invoke(Request $request): JsonResponse
    {
        $uploaded = $request->files->get('file');
        if (!$uploaded instanceof UploadedFile) {
            throw new BadRequestHttpException('Le champ « file » est obligatoire.');
        }
        if (!$uploaded->isValid()) {
            throw new BadRequestHttpException('Le téléversement a échoué : '.$uploaded->getErrorMessage());
        }

        $violations = $this->validator->validate($uploaded, new Assert\Image(
            maxSize: '2M',
            mimeTypes: array_keys(self::EXTENSIONS),
            maxWidth: 4096,
            maxHeight: 4096,
            maxSizeMessage: 'L\'image ne doit pas dépasser {{ limit }} {{ suffix }}.',
            mimeTypesMessage: 'Seules les images PNG, JPEG ou WebP sont acceptées.',
        ));
        if (\count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $target = $this->resolveTarget($request);
        if (!$target instanceof Player && !$this->actor->isAdmin()) {
            throw new AccessDeniedHttpException('Seul un administrateur peut changer l\'image d\'un mode ou d\'un rang.');
        }

        $name = trim((string) $request->request->get('name', $uploaded->getClientOriginalName()));
        $fileName = bin2hex(random_bytes(16)).'.'.self::EXTENSIONS[$uploaded->getMimeType()];
        $uploaded->move($this->uploadDir, $fileName);

        $file = (new File())
            ->setName(mb_substr('' !== $name ? $name : $fileName, 0, 255))
            ->setFilePath(File::URI_PREFIX.$fileName);

        try {
            $this->em->wrapInTransaction(function () use ($file, $target): void {
                $previous = $target instanceof Player ? $target->getAvatar() : $target->getImage();
                $this->em->persist($file);
                $target instanceof Player ? $target->setAvatar($file) : $target->setImage($file);
                $this->em->flush();
                if (null !== $previous) {
                    $this->em->remove($previous);
                    $this->em->flush();
                }
            });
        } catch (Throwable $e) {
            @unlink($this->uploadDir.'/'.$fileName);
            throw $e;
        }

        return new JsonResponse(
            $this->serializer->serialize($file, 'jsonld', ['groups' => ['file:read']]),
            Response::HTTP_CREATED,
            ['Content-Type' => 'application/ld+json; charset=utf-8'],
            true,
        );
    }

    /**
     * Charge la cible désignée par une IRI ou un UUID.
     *
     * @param Request $request requête
     * @return Player|GameMatchMode|Rank
     */
    private function resolveTarget(Request $request): Player|GameMatchMode|Rank
    {
        $given = array_filter(
            array_keys(self::TARGETS),
            static fn (string $field) => '' !== (string) $request->request->get($field, ''),
        );
        if (1 !== \count($given)) {
            throw new BadRequestHttpException('Précisez exactement une cible : player, mode ou rank.');
        }

        $field = array_values($given)[0];
        $class = self::TARGETS[$field];
        $value = (string) $request->request->get($field);

        try {
            $entity = Uuid::isValid($value)
                ? $this->em->find($class, $value)
                : $this->iriConverter->getResourceFromIri($value);
        } catch (Throwable) {
            $entity = null;
        }

        if (!$entity instanceof $class) {
            throw new NotFoundHttpException(\sprintf('Cible « %s » introuvable.', $field));
        }

        return $entity;
    }
}
