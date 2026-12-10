<?php

namespace App\Libraries\Documents;

/** Contexte de l'erreur (l'action pendant laquelle elle s'est produite) */
enum ContexteErreur: string
{
    case CONSULTATION     = 'CONSULTATION';
    case TELECHARGEMENT   = 'TELECHARGEMENT';
    case DEPOT            = 'DEPOT';
    case NOUVELLE_VERSION = 'NOUVELLE_VERSION';
    case DEMANDE          = 'DEMANDE';
    case BUREAU           = 'BUREAU';
    case REFUS            = 'REFUS';
    case SUPPRESSION      = 'SUPPRESSION';
    case CLOTURE          = 'CLOTURE';
    case RESTAURATION     = 'RESTAURATION';
}
