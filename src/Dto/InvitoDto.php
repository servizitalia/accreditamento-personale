<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

readonly class InvitoDto
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Positive]
        public ?int $collaboratoreId = null,

        #[Assert\NotBlank(groups: ['create'])]
        public ?\DateTimeImmutable $scadeIl = null,
    ) {
    }
}






