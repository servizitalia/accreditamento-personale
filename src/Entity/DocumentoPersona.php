<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'allegato')]
class DocumentoPersona
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'documenti')]
    #[ORM\JoinColumn(name: 'collaboratore_id', nullable: false, onDelete: 'CASCADE')]
    public Collaboratore $collaboratore;

    #[ORM\Column(length: 100)]
    public string $tipo;

    #[ORM\Column(name: 'storage_key', length: 500)]
    public string $filePath;

    #[ORM\Column(length: 64, options: ['fixed' => true])]
    public string $hashSha256;

    #[ORM\Column(length: 100, options: ['default' => 'application/octet-stream'])]
    public string $mimeType = 'application/octet-stream';

    #[ORM\Column(nullable: true)]
    public ?int $dimensioneByte = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    public ?Staff $verificatoDa = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $verificatoIl = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $rilasciataIl = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $scadenza = null;

    #[ORM\Column(length: 30)]
    public string $statoVerifica;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $note = null;

    #[ORM\Column]
    public \DateTimeImmutable $caricatoIl;

    public function __construct()
    {
        $this->caricatoIl = new \DateTimeImmutable();
    }
}






