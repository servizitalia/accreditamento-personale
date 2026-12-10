<?php

namespace App\Entity;

use App\Enum\StatoPersona;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'collaboratore')]
class Collaboratore
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\OneToOne(mappedBy: 'collaboratore', targetEntity: DatiRiservati::class, cascade: ['persist', 'remove'])]
    public ?DatiRiservati $datiRiservati = null;

    #[ORM\Column(length: 100)]
    public string $nome;

    #[ORM\Column(length: 100)]
    public string $cognome;

    #[ORM\Column(length: 20)]
    public string $telefono;

    #[ORM\Column(length: 36, unique: true)]
    public string $uuid;

    #[ORM\Column(length: 180, nullable: true)]
    public ?string $email = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $esperienze = null;

    #[ORM\Column(length: 100, nullable: true)]
    public ?string $disponibilita = null;

    #[ORM\Column(length: 40, enumType: StatoPersona::class)]
    public StatoPersona $stato = StatoPersona::NUOVO_CONTATTO;

    #[ORM\Column(length: 64, nullable: true)]
    public ?string $crmExternalId = null;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column]
    public \DateTimeImmutable $updatedAt;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $deletedAt = null;

    /** @var Collection<int, Invito> */
    #[ORM\OneToMany(targetEntity: Invito::class, mappedBy: 'collaboratore')]
    public Collection $inviti;

    /** @var Collection<int, DocumentoPersona> */
    #[ORM\OneToMany(targetEntity: DocumentoPersona::class, mappedBy: 'collaboratore')]
    public Collection $documenti;

    /** @var Collection<int, PresaVisione> */
    #[ORM\OneToMany(targetEntity: PresaVisione::class, mappedBy: 'collaboratore')]
    public Collection $preseVisione;

    /** @var Collection<int, CambioStato> */
    #[ORM\OneToMany(targetEntity: CambioStato::class, mappedBy: 'collaboratore')]
    public Collection $cambiStato;

    /** @var Collection<int, Competenza> */
    #[ORM\ManyToMany(targetEntity: Competenza::class, inversedBy: 'collaboratori')]
    #[ORM\JoinTable(name: 'collaboratore_competenza')]
    #[ORM\JoinColumn(name: 'collaboratore_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'competenza_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    public Collection $competenzeCatalogo;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->uuid = self::newUuid();
        $this->inviti = new ArrayCollection();
        $this->documenti = new ArrayCollection();
        $this->preseVisione = new ArrayCollection();
        $this->cambiStato = new ArrayCollection();
        $this->competenzeCatalogo = new ArrayCollection();
    }

    private static function newUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
    }
}






