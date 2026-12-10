<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

readonly class CompetenzaDto
{
    public function __construct(
        #[Assert\Positive]
        public ?int $competenzaId = null,

        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public ?string $nome = null,

        #[Assert\Type('bool')]
        public ?bool $attiva = null,
    ) {
    }
}






