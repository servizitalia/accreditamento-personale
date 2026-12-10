<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

readonly class PresaVisioneDto
{
    /**
     * @param list<int> $documentiIds
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Positive]
        public int $collaboratoreId,

        #[Assert\NotBlank]
        public array $documentiIds,

        #[Assert\NotBlank]
        public string $ip,

        #[Assert\NotBlank]
        public string $userAgent,
    ) {
    }
}






