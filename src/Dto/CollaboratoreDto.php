<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

readonly class CollaboratoreDto
{
    /**
     * @param list<string>|null $competenze
     */
    public function __construct(
        #[Assert\NotBlank(groups: ['create', 'compila'])]
        #[Assert\Length(max: 100)]
        public ?string $nome = null,

        #[Assert\NotBlank(groups: ['create', 'compila'])]
        #[Assert\Length(max: 100)]
        public ?string $cognome = null,


        #[Assert\NotBlank(groups: ['compila'], message: 'L\'indirizzo è obbligatorio.')]
        #[Assert\Length(max: 255)]
        public ?string $indirizzo = null,


        #[Assert\NotBlank(groups: ['compila'], message: 'L\'email è obbligatoria.')]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public ?string $email = null,


        #[Assert\NotBlank(groups: ['create', 'compila'])]
        #[Assert\Length(max: 20)]
        #[Assert\Regex(pattern: '/^(?=(?:\D*\d){7,15}\D*$)\+?[0-9][0-9\s().-]{5,19}$/', message: 'Il numero di telefono non ha un formato valido.')]
        public ?string $telefono = null,


        #[Assert\NotBlank(groups: ['compila'], message: 'Il codice fiscale è obbligatorio.')]
        #[Assert\Regex(pattern: '/^(?:[A-Z]{6}[0-9]{2}[A-Z][0-9]{2}[A-Z][0-9]{3}[A-Z])?$/i', message: 'Il codice fiscale non ha un formato valido.', groups: ['Default', 'create', 'compila'])]
        public ?string $codiceFiscale = null,

        #[Assert\NotNull(groups: ['compila'], message: 'La data di nascita è obbligatoria.')]
        #[Assert\GreaterThanOrEqual('1900-01-01', message: 'La data di nascita non è valida.')]
        #[Assert\LessThanOrEqual('-18 years', message: 'Devi avere almeno 18 anni.')]
        public ?\DateTimeImmutable $dataNascita = null,

        #[Assert\Count(min: 1, max: 50, minMessage: 'Seleziona almeno una competenza.', maxMessage: 'È possibile selezionare al massimo 50 competenze.', groups: ['compila'])]
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 100)])]
        public ?array $competenze = null,

        #[Assert\Length(max: 10000)]
        public ?string $esperienze = null,

        #[Assert\NotBlank(groups: ['compila'], message: 'La disponibilità è obbligatoria.')]
        #[Assert\Choice(choices: ['', 'Full-time', 'Part-time', 'Fine settimana', 'Solo sera', 'Occasionale / A chiamata', 'Stagionale', 'Flessibile'])]
        #[Assert\Length(max: 100)]
        public ?string $disponibilita = null,

        #[Assert\Type('bool')]
        public ?bool $inpsRegistrato = null,
    ) {
    }
}






