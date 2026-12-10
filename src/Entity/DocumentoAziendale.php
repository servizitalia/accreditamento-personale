<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'documento_aziendale')]
#[ORM\UniqueConstraint(name: 'uniq_documento_aziendale_tipo_versione', columns: ['tipo', 'versione'])]
class DocumentoAziendale
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 30)]
    public string $tipo;

    #[ORM\Column(length: 150)]
    public string $titolo;

    #[ORM\Column(length: 20)]
    public string $versione;

    #[ORM\Column(name: 'storage_key', length: 500)]
    public string $filePath;

    #[ORM\Column(length: 64, options: ['fixed' => true])]
    public string $hashSha256;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    public \DateTimeImmutable $validoDal;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $validoAl = null;

    #[ORM\Column]
    public bool $corrente = false;

    /** @var Collection<int, PresaVisione> */
    #[ORM\OneToMany(targetEntity: PresaVisione::class, mappedBy: 'documentoAziendale')]
    public Collection $preseVisione;

    public function __construct()
    {
        $this->preseVisione = new ArrayCollection();
    }
}






