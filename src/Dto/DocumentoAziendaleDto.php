<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

readonly class DocumentoAziendaleDto
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 30)]
        public ?string $tipo = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 150)]
        public ?string $titolo = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 20)]
        public ?string $versione = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 500)]
        public ?string $storageKey = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(exactly: 64)]
        public ?string $hashSha256 = null,

        #[Assert\NotBlank(groups: ['create'])]
        public ?\DateTimeImmutable $validoDal = null,

        public ?\DateTimeImmutable $validoAl = null,

        public bool $corrente = false,
    ) {
    }
}






