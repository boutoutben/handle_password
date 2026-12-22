<?php

namespace App\Entity;

use App\Repository\RoleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: RoleRepository::class)]
class Role
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private ?Uuid $role_id = null;

    #[ORM\Column(length: 150)]
    private ?string $name = null;

    public function __construct()
    {
        $this->role_id = Uuid::v7();
    }

    public function getRoleId(): ?Uuid
    {
        return $this->role_id;
    }

    public function setRoleId(Uuid $role_id): static
    {
        $this->role_id = $role_id;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }
}
