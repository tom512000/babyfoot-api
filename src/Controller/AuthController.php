<?php

namespace App\Controller;

use App\Entity\AccessCode;
use App\Repository\AccessCodeRepository;
use App\Security\AccessCodeHasher;
use App\Security\CurrentActor;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Security\User\JWTUser;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    /**
     * Échange un code d'accès contre un jeton membre.
     *
     * @param Request $request corps {"code": "..."}
     * @param AccessCodeRepository $accessCodes codes d'accès
     * @param AccessCodeHasher $hasher empreinte des codes
     * @param JWTTokenManagerInterface $jwtManager création du jeton
     * @param EntityManagerInterface $em enregistrement de la dernière utilisation
     * @param RateLimiterFactoryInterface $accessCodeLoginLimiter limite anti force brute
     * @param int $memberTokenTtl durée du jeton en secondes
     * @return JsonResponse {token, expiresAt, roles}
     */
    #[Route('/code', name: 'api_auth_code', methods: ['POST'])]
    public function loginWithCode(
        Request $request,
        AccessCodeRepository $accessCodes,
        AccessCodeHasher $hasher,
        JWTTokenManagerInterface $jwtManager,
        EntityManagerInterface $em,
        RateLimiterFactoryInterface $accessCodeLoginLimiter,
        #[Autowire('%app.member_token_ttl%')] int $memberTokenTtl,
    ): JsonResponse {
        $limiter = $accessCodeLoginLimiter->create($request->getClientIp() ?? 'unknown');
        $limit = $limiter->consume();
        if (!$limit->isAccepted()) {
            return $this->json(
                ['message' => 'Trop de tentatives. Réessayez dans quelques minutes.'],
                Response::HTTP_TOO_MANY_REQUESTS,
                ['Retry-After' => (string) max(1, $limit->getRetryAfter()->getTimestamp() - time())],
            );
        }

        $body = json_decode($request->getContent(), true);
        $plainCode = \is_array($body) ? ($body['code'] ?? null) : null;
        if (!\is_string($plainCode) || '' === trim($plainCode)) {
            return $this->json(['message' => 'Le champ « code » est obligatoire.'], Response::HTTP_BAD_REQUEST);
        }

        $now = new DateTime();
        $accessCode = $accessCodes->findOneBy(['codeHash' => $hasher->hash($plainCode)]);
        if (null === $accessCode || !$accessCode->isUsable($now)) {
            return $this->json(['message' => 'Code d\'accès invalide ou expiré.'], Response::HTTP_UNAUTHORIZED);
        }

        $limiter->reset();
        $accessCode->markUsed($now);
        $em->flush();

        $expiresAt = $now->getTimestamp() + $memberTokenTtl;
        if (null !== $accessCode->getExpiresAt()) {
            $expiresAt = min($expiresAt, $accessCode->getExpiresAt()->getTimestamp());
        }

        $user = new JWTUser(AccessCode::IDENTIFIER_PREFIX.$accessCode->getId(), ['ROLE_MEMBER']);
        $token = $jwtManager->createFromPayload($user, ['exp' => $expiresAt, 'label' => $accessCode->getLabel()]);

        return $this->json([
            'token' => $token,
            'expiresAt' => date(DATE_ATOM, $expiresAt),
            'roles' => $user->getRoles(),
        ]);
    }

    /**
     * Identité de l'utilisateur connecté.
     *
     * @param CurrentActor $actor auteur de la requête
     * @return JsonResponse {name, roles, isAdmin}
     */
    #[Route('/me', name: 'api_auth_me', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function me(CurrentActor $actor): JsonResponse
    {
        return $this->json([
            'name' => $actor->describe(),
            'roles' => $this->getUser()?->getRoles() ?? [],
            'isAdmin' => $actor->isAdmin(),
        ]);
    }
}
