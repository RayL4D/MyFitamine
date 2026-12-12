<?php

namespace App\Libraries\Agenda;

/** Contexte de l'erreur (l'action pendant laquelle elle s'est produite) */
enum ContexteErreur: string
{
    case CREATION     = 'CREATION';
    case MODIFICATION = 'MODIFICATION';
    case ANNULATION   = 'ANNULATION';
}
