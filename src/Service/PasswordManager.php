<?php

namespace App\Service;

use App\DTO\CreatePasswordDto;
use App\Entity\Password;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class PasswordManager
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function createPassword(
        CreatePasswordDto $dto,
        User $user
    ): Password {

        // Création de l'entité
        $password = new Password();

        // Remplissage des propriétés
        $password->setWebsiteName($dto->website_name);
        $password->setEmail($dto->email);
        $password->setUrl($dto->url);
        $password->setPassword(
            $dto->encryptedPassword
        );

        // Association avec l'utilisateur connecté
        $password->setUser($user);

        // Enregistrement en base de données
        $this->entityManager->persist($password);
        $this->entityManager->flush();

        return $password;
    }
}