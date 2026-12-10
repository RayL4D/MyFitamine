<?php

namespace App\Libraries\Vote;

/** Contexte de l'erreur (l'action pendant laquelle elle s'est produite) */
enum ContexteErreur: string
{
    case VOTE       = 'VOTE';
    case CREATION   = 'CREATION';
    case PARAMETRES = 'PARAMETRES';
}
