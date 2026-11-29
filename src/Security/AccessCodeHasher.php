<?php

namespace App\Security;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class AccessCodeHasher
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        #[Autowire('%kernel.secret%')] private readonly string $secret,
    ) {
    }

    /**
     * Normalise un code : majuscules, sans espaces ni tirets.
     *
     * @param string $code code saisi
     * @return string
     */
    public function normalize(string $code): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/', '', $code));
    }

    /**
     * Empreinte HMAC-SHA256 du code normalisé.
     *
     * @param string $code code en clair
     * @return string
     */
    public function hash(string $code): string
    {
        if ('' === $this->secret) {
            throw new LogicException('APP_SECRET doit être défini pour hacher les codes d\'accès.');
        }

        return hash_hmac('sha256', $this->normalize($code), $this->secret);
    }

    /**
     * Génère un code lisible, ex. K7QM-3XPA.
     *
     * @return string
     */
    public function generate(): string
    {
        $chars = '';
        for ($i = 0; $i < 8; ++$i) {
            $chars .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
        }

        return substr($chars, 0, 4).'-'.substr($chars, 4);
    }
}
