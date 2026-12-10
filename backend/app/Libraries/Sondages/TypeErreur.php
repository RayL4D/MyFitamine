<?php

namespace App\Libraries\Sondages;

/** Type d'erreur (ce qui ne va pas) */
enum TypeErreur: string
{
    case PAS_MEMBRE        = 'PAS_MEMBRE';
    case PAS_MODERATEUR    = 'PAS_MODERATEUR';
    case QUESTION_INVALIDE = 'QUESTION_INVALIDE';
    case NOMBRE_OPTIONS    = 'NOMBRE_OPTIONS';
    case OPTION_INVALIDE   = 'OPTION_INVALIDE';
    case OPTIONS_EN_DOUBLE = 'OPTIONS_EN_DOUBLE';
    case DATE_FIN_INVALIDE = 'DATE_FIN_INVALIDE';
    case SONDAGE_INCONNU   = 'SONDAGE_INCONNU';
    case SONDAGE_TERMINE   = 'SONDAGE_TERMINE';
    case OPTION_INCONNUE   = 'OPTION_INCONNUE';
    case DEJA_REPONDU      = 'DEJA_REPONDU';
}
