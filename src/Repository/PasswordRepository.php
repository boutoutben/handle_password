<?php

namespace App\Repository;

use App\Entity\Password;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

class PasswordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Password::class);
    }

    /**
     * Récupère tous les mots de passe d'un utilisateur.
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.user = :user')
            ->setParameter('user', $user)
            ->orderBy('p.webite_name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche un mot de passe par son identifiant et son utilisateur.
     */
    public function findOneByIdAndUser(Uuid $id, User $user): ?Password
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.password_id = :id')
            ->andWhere('p.user = :user')
            ->setParameter('id', $id)
            ->setParameter('user', $user)
            ->getQuery()
            ->getOneOrNullResult();
    }
}