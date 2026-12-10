<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'cambio_stato')]
class CambioStato
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'cambiStato')]
    #[ORM\JoinColumn(name: 'collaboratore_id', nullable: false, onDelete: 'CASCADE')]
    public Collaboratore $collaboratore;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    public ?Staff $staff = null;

    #[ORM\Column(length: 20)]
    public string $attore = 'staff';

    #[ORM\Column(length: 40)]
    public string $daStato;

    #[ORM\Column(length: 40)]
    public string $aStato;

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $motivo = null;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}






