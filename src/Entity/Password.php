<?php 
    namespace App\Entity;

use App\Repository\PasswordRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

    #[ORM\Entity(repositoryClass: PasswordRepository::class)]
    #[ORM\Table(name: 'passwords')]
    class Password {
        #[ORM\Id]
        #[ORM\Column(type: 'uuid', unique: true)]
        private ?Uuid $password_id = null;

        #[ORM\Column(length: 100, unique: true)]
        private ?string $webite_name = null;

        #[ORM\Column()]
        private ?string $email = null;

        #[ORM\Column(type: 'text')]
        private ?string $password = null;

        #[ORM\Column(nullable:true)]
        private ?string $url;

        #[ORM\ManyToOne(inversedBy: 'passwords')]
        #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'user_id', nullable: false)]
        private ?User $user = null;

        public function __construct() {
            $this->password_id = Uuid::v7();
        }

        public function getId(): ?Uuid
        {
            return $this->password_id;
        }

        public function getEmail(): ?string
        {
            return $this->email;
        }

        public function setEmail(string $email): static
        {
            $this->email = $email;
            return $this;
        }

        public function getWebsiteName(): ?string 
        {
            return $this->webite_name;
        }

        public function setWebsiteName(string $website_name): static
        {
            $this->webite_name = $website_name;
            return $this;
        }

        public function getPassword(): ?string
        {
            return $this->password;
        }

        public function setPassword(string $password): static
        {
            $this->password = $password;
            return $this;
        }

        public function getUrl(): ?string
        {
            return $this->url;
        }

        public function setUrl(string $url): static
        {
            $this->url = $url;
            return $this;
        }

        public function getUser(): ?User
        {
            return $this->user;
        }

        public function setUser(?User $user): static
        {
            $this->user = $user;
            return $this;
        }

    }