<?php

namespace App\Enum;

enum StatoPersona: string
{
    case NUOVO_CONTATTO = 'nuovo_contatto';
    case REGISTRAZIONE_INVIATA = 'registrazione_inviata';
    case DA_VERIFICARE = 'da_verificare';
    case DOCUMENTAZIONE_INCOMPLETA = 'documentazione_incompleta';
    case ACCREDITATO = 'accreditato';
    case CONVOCABILE = 'convocabile';
    case SOSPESO = 'sospeso';

    public function canTransitionTo(self $next): bool
    {
        return $next !== $this;
    }
}






