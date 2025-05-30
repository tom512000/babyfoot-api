<?php

namespace App\Controller;

use ApiPlatform\Metadata\IriConverterInterface;
use App\Entity\File;
use App\Entity\GameMatchMode;
use App\Entity\Rank;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\SerializerInterface;

#[AsController]
class FileUploadController
{
    /**
     * @throws ORMException
     */
    public function __invoke(
        Request $request,
        EntityManagerInterface $em,
        SerializerInterface $serializer,
        IriConverterInterface $iriConverter
    ): JsonResponse
    {
        $uploadedFile = $request->files->get('file');
        $name = $request->request->get('name');

        if (!$uploadedFile || !$name) {
            throw new BadRequestHttpException('les champs file et name sont obligatoires');
        }

        $uploadDir = __DIR__.'/../../public/uploads/files';
        $safeName = uniqid().'.'.$uploadedFile->guessExtension();
        $uploadedFile->move($uploadDir, $safeName);

        $file = new File();
        $file->setName($name);
        $file->setFilePath('/uploads/files/'.$safeName);

        if ($request->request->has('mode')) {
            $modeIri = $request->request->get('mode');
            $mode = $iriConverter->getResourceFromIri($modeIri);
            $file->setGameMatchMode($mode);
        }

        if ($request->request->has('rank')) {
            $rankIri = $request->request->get('rank');
            $rank = $iriConverter->getResourceFromIri($rankIri);
            $file->setRank($rank);
        }

        if ($request->request->has('player')) {
            $playerIri = $request->request->get('player');
            $player = $iriConverter->getResourceFromIri($playerIri);
            $file->setPlayer($player);
        }

        $em->persist($file);
        $em->flush();

        $json = $serializer->serialize($file, 'json', ['groups' => ['file:get']]);

        return new JsonResponse($json, 201, [], true);
    }
}
