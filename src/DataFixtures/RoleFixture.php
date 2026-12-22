<?php

namespace App\DataFixtures;

use App\Entity\Role;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class RoleFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $user = new Role();
        $user->setName("USER_CONNECTED");
        $manager->persist($user);

        $admin = new Role();
        $admin->setName("ADMIN");
        $manager->persist($admin);


        $manager->flush();
    }
}
