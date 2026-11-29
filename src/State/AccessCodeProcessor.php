<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\AccessCode;
use App\Repository\AccessCodeRepository;
use App\Security\AccessCodeHasher;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<AccessCode, AccessCode> */
final class AccessCodeProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')] private readonly ProcessorInterface $persistProcessor,
        private readonly AccessCodeRepository $accessCodes,
        private readonly AccessCodeHasher $hasher,
    ) {
    }

    /**
     * Génère le code si besoin et n'en garde que l'empreinte.
     *
     * @param AccessCode $data code d'accès
     * @param Operation $operation opération
     * @param array<string, mixed> $uriVariables variables d'URI
     * @param array<string, mixed> $context contexte
     * @return AccessCode
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($operation instanceof Post && null === $data->getPlainCode()) {
            $data->setPlainCode($this->hasher->generate());
        }

        if (null !== $data->getPlainCode()) {
            $hash = $this->hasher->hash($data->getPlainCode());
            $existing = $this->accessCodes->findOneBy(['codeHash' => $hash]);
            if (null !== $existing && $existing !== $data) {
                throw new UnprocessableEntityHttpException('Ce code est déjà utilisé.');
            }
            $data->setCodeHash($hash);
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
