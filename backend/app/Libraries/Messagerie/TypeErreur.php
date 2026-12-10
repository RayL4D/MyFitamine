<?php

namespace App\Libraries\Messagerie;

/** Type d'erreur (ce qui ne va pas) */
enum TypeErreur: string
{
    case PAS_MEMBRE           = 'PAS_MEMBRE';
    case PAS_MODERATEUR       = 'PAS_MODERATEUR';
    case PAS_AUTEUR           = 'PAS_AUTEUR';
    case MESSAGE_VIDE         = 'MESSAGE_VIDE';
    case MESSAGE_INCONNU      = 'MESSAGE_INCONNU';
    case MESSAGE_CITE_INCONNU = 'MESSAGE_CITE_INCONNU';
    case ADHERENT_INCONNU     = 'ADHERENT_INCONNU';
    case ABONNEMENT_INVALIDE  = 'ABONNEMENT_INVALIDE';
    case NOM_INVALIDE         = 'NOM_INVALIDE';
    case MEMBRES_MANQUANTS    = 'MEMBRES_MANQUANTS';
}
