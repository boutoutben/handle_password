<?php

namespace App\DataFixtures;

use App\Entity\Password;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class PasswordFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // Récupération des utilisateurs
        $users = $manager->getRepository(User::class)->findAll();

        foreach ($users as $user) {

            // Générer 3 mots de passe par utilisateur
            for ($i = 0; $i < 3; $i++) {
                $password = new Password();

                $password->setWebsiteName($faker->company());
                $password->setEmail($faker->safeEmail());
                $password->setPassword($faker->password(12, 20));
                $password->setUrl($faker->url());

                $password->setUser($user);

                $manager->persist($password);
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }
}

