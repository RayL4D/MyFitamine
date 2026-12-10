<?php

namespace App\Libraries\Sondages;

/** Contexte de l'erreur (l'action pendant laquelle elle s'est produite) */
enum ContexteErreur: string
{
    case CREATION = 'CREATION';
    case REPONSE  = 'REPONSE';
}
