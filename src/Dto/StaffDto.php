<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

readonly class StaffDto
{
    /**
     * @param list<string>|null $roles
     */
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public ?string $email = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(min: 8, max: 255)]
        public ?string $password = null,

        public ?array $roles = null,
    ) {
    }
}







