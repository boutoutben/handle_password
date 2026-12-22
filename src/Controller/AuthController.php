<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\SecretCipher;
use App\Service\TotpService;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class AuthController extends AbstractController
{
    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        Security $security,
        #[Autowire(service: 'limiter.login')] RateLimiterFactory $loginLimiter
    ): JsonResponse {
        $limiter = $loginLimiter->create($request->getClientIp() ?? 'unknown');
        if (false === $limiter->consume(1)->isAccepted()) {
            return $this->json([
                'success' => false,
                'message' => 'Trop de tentatives. Réessayez plus tard.',
            ], 429);
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json(['success' => false, 'message' => 'JSON invalide.'], 400);
        }

        $identifier = \is_string($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : '';
        $password = \is_string($data['password'] ?? null) ? $data['password'] : '';

        if ($identifier === '' || $password === '') {
            return $this->json(['success' => false, 'message' => 'Identifiants requis.'], 400);
        }

        /** @var User|null $user */
        $user = $userRepository->createQueryBuilder('u')
            ->where('LOWER(u.email) = :identifier OR LOWER(u.username) = :identifier')
            ->setParameter('identifier', $identifier)
            ->getQuery()
            ->getOneOrNullResult();
        
        if (!$user || !$passwordHasher->isPasswordValid($user, $password)) {
            return $this->json([
                'success' => false,
                'data' => $data,
                'message' => 'Email ou mot de passe incorrect.',
            ], 401);
        }

        // Ouvre une session authentifiée et déclenche la migration/rotation gérée par Symfony
        $security->login($user, 'security.authenticator.json_login.main'); // ou le nom de ton authenticator / firewall

        // Si le mot de passe nécessite un rehash (ex. montée de coût Argon2id)
        if ($passwordHasher->needsRehash($user)) {
            $user->setPassword($passwordHasher->hashPassword($user, $password));
            // flush via EntityManagerInterface si tu veux persister
        }

        return $this->json([
            'success' => true,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
            ],
        ]);
    }


    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    public function me(#[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json([
                'authenticated' => false,
                'message' => 'Non authentifié.',
            ], 401);
        }

        return $this->json([
            'authenticated' => true,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'username' => $user->getUsername(),
            ],
        ]);
    }
}