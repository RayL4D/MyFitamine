<?php

namespace App\Libraries\Messagerie;

/** Contexte de l'erreur (l'action pendant laquelle elle s'est produite) */
enum ContexteErreur: string
{
    case PUBLICATION = 'PUBLICATION';
    case SUPPRESSION   = 'SUPPRESSION';
    case ABONNEMENT    = 'ABONNEMENT';
    case NOTIFICATIONS = 'NOTIFICATIONS';
    case LECTURE       = 'LECTURE';
    case CREATION      = 'CREATION';
    case MEMBRES       = 'MEMBRES';
}
