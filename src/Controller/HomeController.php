<?php

namespace App\Controller;

use App\DTO\CreatePasswordDto;
use App\Entity\User;
use App\Repository\PasswordRepository;
use App\Service\PasswordManager;
use App\Service\RsaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('base.html.twig');
    }

    #[Route('/api/passwords', name: 'api_passwords', methods: ['GET'])]
    public function passwords(
        #[CurrentUser] ?User $user,
        PasswordRepository $passwordRepository
    ): JsonResponse {
        if (!$user) {
            return $this->json([
                'authenticated' => false,
                'message' => 'Non authentifié.',
            ], 401);
        }

        $passwords = array_map(
            static fn ($password): array => [
                'id' => $password->getId()?->toString(),
                'websiteName' => $password->getWebsiteName(),
                'email' => $password->getEmail(),
                'url' => $password->getUrl(),
            ],
            $passwordRepository->findByUser($user)
        );

        return $this->json([
            'passwords' => $passwords,
        ]);
    }

    #[Route('/api/passwords', name: 'api_password_create', methods: ['POST'])]
    public function createPassword(
        Request $request,
        #[CurrentUser] ?User $user,
        PasswordManager $passwordManager,
        RsaService $rsaService,
        ValidatorInterface $validator
    ): JsonResponse {
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Non authentifié.',
            ], 401);
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json([
                'success' => false,
                'message' => 'JSON invalide.',
            ], 400);
        }

        $plainPassword = \is_string($data['password'] ?? null) ? $data['password'] : '';
        if ($plainPassword === '' || mb_strlen($plainPassword) > 1024) {
            return $this->json([
                'success' => false,
                'message' => 'Le mot de passe est obligatoire et ne doit pas dépasser 1024 caractères.',
            ], 422);
        }

        $email = \is_string($data['email'] ?? null) ? $data['email'] : '';
        $websiteName = \is_string($data['websiteName'] ?? null) ? $data['websiteName'] : '';
        $url = \is_string($data['url'] ?? null) ? $data['url'] : '';
        $encryptedPassword = json_encode(
            $rsaService->encrypt(['password' => $plainPassword]),
            JSON_THROW_ON_ERROR
        );
        $dto = new CreatePasswordDto($email, $websiteName, $url, $encryptedPassword);
        $errors = $validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Certaines informations sont invalides.',
                'errors' => array_map(
                    static fn ($error): string => $error->getMessage(),
                    iterator_to_array($errors)
                ),
            ], 422);
        }

        $password = $passwordManager->createPassword($dto, $user);

        return $this->json([
            'success' => true,
            'password' => [
                'id' => $password->getId()?->toString(),
                'websiteName' => $password->getWebsiteName(),
                'email' => $password->getEmail(),
                'url' => $password->getUrl(),
            ],
        ], 201);
    }

    #[Route('/api/passwords/{id}/reveal', name: 'api_password_reveal', methods: ['POST'])]
    public function reveal(
        string $id,
        Request $request,
        #[CurrentUser] ?User $user,
        PasswordRepository $passwordRepository,
        UserPasswordHasherInterface $passwordHasher,
        RsaService $rsaService
    ): JsonResponse {
        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Non authentifié.',
            ], 401);
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json([
                'success' => false,
                'message' => 'JSON invalide.',
            ], 400);
        }

        $accountPassword = \is_string($data['accountPassword'] ?? null)
            ? $data['accountPassword']
            : '';

        if ($accountPassword === '') {
            return $this->json([
                'success' => false,
                'message' => 'Mot de passe du compte requis.',
            ], 422);
        }

        if (!$passwordHasher->isPasswordValid($user, $accountPassword)) {
            return $this->json([
                'success' => false,
                'message' => 'Mot de passe du compte incorrect.',
            ], 403);
        }

        try {
            $uuid = Uuid::fromString($id);
        } catch (\InvalidArgumentException) {
            return $this->json([
                'success' => false,
                'message' => 'Mot de passe introuvable.',
            ], 404);
        }

        $password = $passwordRepository->findOneByIdAndUser($uuid, $user);
        if (!$password) {
            return $this->json([
                'success' => false,
                'message' => 'Mot de passe introuvable.',
            ], 404);
        }

        try {
            $payload = json_decode($password->getPassword() ?? '', true, 512, JSON_THROW_ON_ERROR);
            $decryptedData = $rsaService->decrypt($payload);
        } catch (\InvalidArgumentException|\JsonException|\RuntimeException) {
            return $this->json([
                'success' => false,
                'message' => 'Impossible de déchiffrer ce mot de passe.',
            ], 500);
        }

        if (!\is_string($decryptedData['password'] ?? null)) {
            return $this->json([
                'success' => false,
                'message' => 'Le mot de passe enregistré est invalide.',
            ], 500);
        }

        return $this->json([
            'success' => true,
            'password' => $decryptedData['password'],
        ]);
    }
}