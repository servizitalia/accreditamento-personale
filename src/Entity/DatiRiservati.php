<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'dati_riservati')]
class DatiRiservati
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'datiRiservati', targetEntity: Collaboratore::class)]
    #[ORM\JoinColumn(name: 'collaboratore_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    public Collaboratore $collaboratore;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $codiceFiscaleCifrato = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    public ?string $codiceFiscaleIndice = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $dataNascita = null;

    #[ORM\Column(length: 512, nullable: true)]
    public ?string $indirizzoCifrato = null;

    #[ORM\Column(length: 512, nullable: true)]
    public ?string $ibanCifrato = null;

    #[ORM\Column(nullable: true)]
    public ?bool $inpsDichiarato = null;

    #[ORM\Column(nullable: true)]
    public ?bool $inpsVerificato = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $inpsVerificatoIl = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    public ?Staff $inpsVerificatoDa = null;
}






