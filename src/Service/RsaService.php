<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class RsaService
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/config/rsa/public.pem')]
        private string $publicKeyPath,
        #[Autowire('%kernel.project_dir%/config/rsa/private.pem')]
        private string $privateKeyPath,
        #[Autowire(env: 'RSA_PASSPHRASE')]
        private string $passphrase,
    ) {
    }

    public function encrypt(array $data): array
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        $aesKey = random_bytes(32);
        $iv = random_bytes(12);

        $cipher = openssl_encrypt($json, 'aes-256-gcm', $aesKey, OPENSSL_RAW_DATA, $iv, $tag);
        $publicKey = openssl_pkey_get_public(file_get_contents($this->publicKeyPath));

        if (false === $cipher || !$publicKey
            || !openssl_public_encrypt($aesKey, $encryptedKey, $publicKey, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw new \RuntimeException('Échec du chiffrement');
        }

        return [
            'key' => base64_encode($encryptedKey),
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'data' => base64_encode($cipher),
        ];
    }

    public function decrypt(array $payload): array
    {
        foreach (['key', 'iv', 'tag', 'data'] as $field) {
            if (!is_string($payload[$field] ?? null)) {
                throw new \InvalidArgumentException("Champ manquant ou invalide : $field");
            }
            $payload[$field] = base64_decode($payload[$field], true);
            if (false === $payload[$field]) {
                throw new \InvalidArgumentException("Base64 invalide : $field");
            }
        }

        if (12 !== strlen($payload['iv']) || 16 !== strlen($payload['tag'])) {
            throw new \InvalidArgumentException('IV ou tag invalide');
        }

        $privateKey = openssl_pkey_get_private(file_get_contents($this->privateKeyPath), $this->passphrase);

        if (!$privateKey
            || !openssl_private_decrypt($payload['key'], $aesKey, $privateKey, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw new \RuntimeException('Échec du déchiffrement');
        }

        $json = openssl_decrypt($payload['data'], 'aes-256-gcm', $aesKey, OPENSSL_RAW_DATA, $payload['iv'], $payload['tag']);

        if (false === $json) {
            throw new \RuntimeException('Échec du déchiffrement');
        }

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}