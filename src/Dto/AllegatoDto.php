<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

readonly class AllegatoDto
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Positive]
        public ?int $collaboratoreId = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 100)]
        public ?string $tipo = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 500)]
        public ?string $storageKey = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(exactly: 64)]
        public ?string $sha256 = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 100)]
        public ?string $mimeType = null,

        #[Assert\PositiveOrZero]
        public ?int $dimensioneByte = null,

        public ?\DateTimeImmutable $rilasciataIl = null,

        public ?\DateTimeImmutable $scadenza = null,

        #[Assert\Length(max: 30)]
        public ?string $statoVerifica = null,

        public ?string $note = null,
    ) {
    }
}






