<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'presa_visione')]
class PresaVisione
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'preseVisione')]
    #[ORM\JoinColumn(name: 'collaboratore_id', nullable: false, onDelete: 'CASCADE')]
    public Collaboratore $collaboratore;

    #[ORM\ManyToOne(inversedBy: 'preseVisione')]
    #[ORM\JoinColumn(nullable: false)]
    public DocumentoAziendale $documentoAziendale;

    #[ORM\Column]
    public \DateTimeImmutable $visualizzatoIl;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $accettatoIl = null;

    #[ORM\Column(length: 45)]
    public string $ip;

    #[ORM\Column(length: 255)]
    public string $userAgent;

    #[ORM\Column(length: 64, options: ['fixed' => true])]
    public string $hashSha256AlMomento;

    public function __construct()
    {
        $this->visualizzatoIl = new \DateTimeImmutable();
    }
}






