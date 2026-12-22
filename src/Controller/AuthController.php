<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\SessionLoginAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class AuthController extends AbstractController
{
    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer,
        Security $security,
        #[Autowire('%env(MAILER_DSN)%')] string $mailerDsn,
        #[Autowire('%env(MAILER_FROM)%')] string $mailerFrom,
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
                'message' => 'Email ou mot de passe incorrect.',
            ], 401);
        }

        $emailCode = \is_string($data['emailCode'] ?? null) ? trim($data['emailCode']) : '';
        $session = $request->getSession();
        $userId = $user->getId()?->toString();

        if ($emailCode === '') {
            if (str_starts_with($mailerDsn, 'null://')) {
                return $this->json([
                    'success' => false,
                    'message' => 'Le service d’envoi d’emails n’est pas configuré.',
                ], 503);
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $email = (new Email())
                ->from($mailerFrom)
                ->to($user->getEmail())
                ->subject('Votre code de connexion Handle Password')
                ->text(sprintf(
                    "Votre code de connexion est : %s\n\nCe code expire dans 10 minutes. Si vous n’êtes pas à l’origine de cette demande, ignorez cet email.",
                    $code
                ));

            try {
                $mailer->send($email);
            } catch (TransportExceptionInterface) {
                return $this->json([
                    'success' => false,
                    'message' => 'Impossible d’envoyer le code par email. Réessayez plus tard.',
                ], 503);
            }

            $session->set('login_2fa_user_id', $userId);
            $session->set('login_2fa_code_hash', password_hash($code, PASSWORD_DEFAULT));
            $session->set('login_2fa_expires_at', time() + 600);

            return $this->json([
                'success' => true,
                'requiresEmailCode' => true,
                'message' => 'Un code de connexion a été envoyé par email.',
            ]);
        }

        $codeHash = $session->get('login_2fa_code_hash');
        $expiresAt = $session->get('login_2fa_expires_at');
        if (
            !preg_match('/^\d{6}$/D', $emailCode)
            || $session->get('login_2fa_user_id') !== $userId
            || !\is_string($codeHash)
            || !\is_int($expiresAt)
            || $expiresAt < time()
            || !password_verify($emailCode, $codeHash)
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Le code email est invalide ou expiré. Demandez un nouveau code.',
            ], 401);
        }

        $session->remove('login_2fa_user_id');
        $session->remove('login_2fa_code_hash');
        $session->remove('login_2fa_expires_at');

        if ($passwordHasher->needsRehash($user)) {
            $user->setPassword($passwordHasher->hashPassword($user, $password));
        }

        $entityManager->flush();
        $security->login($user, SessionLoginAuthenticator::class);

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