<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invito')]
class Invito
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'inviti')]
    #[ORM\JoinColumn(name: 'collaboratore_id', nullable: false, onDelete: 'CASCADE')]
    public Collaboratore $collaboratore;

    #[ORM\ManyToOne(inversedBy: 'inviti')]
    #[ORM\JoinColumn(name: 'creato_da_staff_id', nullable: false)]
    public Staff $creatoDaStaff;

    #[ORM\Column(length: 64, unique: true, options: ['fixed' => true])]
    public string $tokenHash;

    #[ORM\Column]
    public \DateTimeImmutable $scadeIl;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $apertoIl = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $completatoIl = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $revocatoIl = null;

    #[ORM\Column(length: 20, nullable: true)]
    public ?string $telefonoDestinatario = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::TEXT, nullable: true)]
    public ?string $bozzaCifrata = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $bozzaAggiornataIl = null;
}






