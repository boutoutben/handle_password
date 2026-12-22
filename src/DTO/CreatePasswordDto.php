<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class CreatePasswordDto
{
    public function __construct(

        // Email
        #[Assert\NotBlank(message: "L'email est obligatoire.")]
        #[Assert\Email(message: "L'adresse email est invalide.")]
        #[Assert\Length(
            max: 255,
            maxMessage: "L'email ne doit pas dépasser 255 caractères."
        )]
        public string $email,

        // Nom du site
        #[Assert\NotBlank(message: "Le nom du site est obligatoire.")]
        #[Assert\Length(
            min: 2,
            max: 100,
            minMessage: "Le nom doit contenir au moins 2 caractères.",
            maxMessage: "Le nom ne doit pas dépasser 100 caractères."
        )]
        #[Assert\Regex(
            pattern: '/^[\p{L}\p{N}\s._-]+$/u',
            message: "Le nom du site contient des caractères interdits."
        )]
        public string $website_name,

        // URL
        #[Assert\NotBlank(message: "L'URL est obligatoire.")]
        #[Assert\Url(
            protocols: ['https'],
            message: "L'URL doit être valide et utiliser HTTPS."
        )]
        #[Assert\Length(max: 255)]
        public string $url,

        // Mot de passe chiffré
        #[Assert\NotBlank(message: "Le mot de passe chiffré est obligatoire.")]
        #[Assert\Length(max: 4096)]
        public string $encryptedPassword

    ) {}
}
