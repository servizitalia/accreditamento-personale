<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'staff')]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
class Staff implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    public string $email;

    /** @var list<string> */
    #[ORM\Column]
    public array $roles = [];

    #[ORM\Column]
    public string $password;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    /** @var Collection<int, Invito> */
    #[ORM\OneToMany(targetEntity: Invito::class, mappedBy: 'creatoDaStaff')]
    public Collection $inviti;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->inviti = new ArrayCollection();
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function eraseCredentials(): void
    {
    }
}







