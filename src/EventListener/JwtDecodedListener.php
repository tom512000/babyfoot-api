<?php

namespace App\EventListener;

use App\Entity\AccessCode;
use App\Repository\AccessCodeRepository;
use App\Repository\UserRepository;
use DateTimeImmutable;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTDecodedEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Ramsey\Uuid\Uuid;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: Events::JWT_DECODED)]
final class JwtDecodedListener
{
    public function __construct(
        private readonly AccessCodeRepository $accessCodes,
        private readonly UserRepository $users,
    ) {
    }

    /**
     * Invalide le jeton si son code d'accès ou son admin n'est plus valide.
     *
     * @param JWTDecodedEvent $event jeton décodé
     * @return void
     */
    public function __invoke(JWTDecodedEvent $event): void
    {
        $identifier = $event->getPayload()['username'] ?? null;
        if (!\is_string($identifier) || '' === $identifier) {
            $event->markAsInvalid();

            return;
        }

        if (str_starts_with($identifier, AccessCode::IDENTIFIER_PREFIX)) {
            $id = substr($identifier, \strlen(AccessCode::IDENTIFIER_PREFIX));
            $code = Uuid::isValid($id) ? $this->accessCodes->find($id) : null;

            if (null === $code || !$code->isUsable(new DateTimeImmutable())) {
                $event->markAsInvalid();
            }

            return;
        }

        if (null === $this->users->findOneBy(['username' => $identifier])) {
            $event->markAsInvalid();
        }
    }
}
