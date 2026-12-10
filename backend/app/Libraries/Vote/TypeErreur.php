<?php

namespace App\Libraries\Vote;

/** Type d'erreur (ce qui ne va pas) */
enum TypeErreur: string
{
    case ADHERENT_INCONNU     = 'ADHERENT_INCONNU';
    case PAS_BUREAU           = 'PAS_BUREAU';
    case PAS_RESPONSABLE      = 'PAS_RESPONSABLE';
    case VOTE_INCONNU         = 'VOTE_INCONNU';
    case VOTE_FERME           = 'VOTE_FERME';
    case TROP_JEUNE           = 'TROP_JEUNE';
    case PAS_AUTORISE         = 'PAS_AUTORISE';
    case DEJA_VOTE            = 'DEJA_VOTE';
    case CHOIX_INVALIDE       = 'CHOIX_INVALIDE';
    case FRACTION_INVALIDE    = 'FRACTION_INVALIDE';
    case PORTEE_INVALIDE      = 'PORTEE_INVALIDE';
    case TITRE_INVALIDE       = 'TITRE_INVALIDE';
    case DATES_INVALIDES      = 'DATES_INVALIDES';
    case AUCUN_VOTANT         = 'AUCUN_VOTANT';
    case ECHEC_ENREGISTREMENT = 'ECHEC_ENREGISTREMENT';
}
