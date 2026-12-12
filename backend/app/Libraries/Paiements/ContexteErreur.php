<?php

namespace App\Libraries\Paiements;

/** Contexte de l'erreur (l'action pendant laquelle elle s'est produite) */
enum ContexteErreur: string
{
    case SAISIE       = 'SAISIE';
    case MODIFICATION = 'MODIFICATION';
    case SUPPRESSION  = 'SUPPRESSION';
    case IMPORT       = 'IMPORT';
    case EXPORT       = 'EXPORT';
}
