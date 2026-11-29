<?php

namespace App\Security;

use App\Entity\AccessCode;
use App\Entity\User;
use App\Repository\AccessCodeRepository;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\SecurityBundle\Security;

final class CurrentActor
{
    public function __construct(
        private readonly Security $security,
        private readonly AccessCodeRepository $accessCodes,
    ) {
    }

    /**
     * Indique si la requête vient d'un admin.
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->security->isGranted(User::ROLE_ADMIN);
    }

    /**
     * Auteur de la requête : identifiant admin ou libellé du code d'accès.
     *
     * @return string|null null si anonyme
     */
    public function describe(): ?string
    {
        $identifier = $this->security->getUser()?->getUserIdentifier();
        if (null === $identifier) {
            return null;
        }

        if (str_starts_with($identifier, AccessCode::IDENTIFIER_PREFIX)) {
            $id = substr($identifier, \strlen(AccessCode::IDENTIFIER_PREFIX));
            $label = Uuid::isValid($id) ? $this->accessCodes->find($id)?->getLabel() : null;

            return 'Code « '.($label ?? 'inconnu').' »';
        }

        return $identifier;
    }
}
