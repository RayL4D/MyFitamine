<?php

namespace App\Libraries\Agenda;

/** Type d'erreur (ce qui ne va pas) */
enum TypeErreur: string
{
    case PAS_BUREAU           = 'PAS_BUREAU';
    case EVENEMENT_INCONNU    = 'EVENEMENT_INCONNU';
    case EVENEMENT_ANNULE     = 'EVENEMENT_ANNULE';
    case TITRE_INVALIDE       = 'TITRE_INVALIDE';
    case TYPE_INVALIDE        = 'TYPE_INVALIDE';
    case COULEUR_INVALIDE     = 'COULEUR_INVALIDE';
    case DEBUT_INVALIDE       = 'DEBUT_INVALIDE';
    case FIN_INVALIDE         = 'FIN_INVALIDE';
    case VISIBILITE_INVALIDE  = 'VISIBILITE_INVALIDE';
    case GROUPE_INVALIDE      = 'GROUPE_INVALIDE';
    case MODALITE_INVALIDE    = 'MODALITE_INVALIDE';
    case ADRESSE_MANQUANTE    = 'ADRESSE_MANQUANTE';
    case LIEN_VISIO_INVALIDE  = 'LIEN_VISIO_INVALIDE';
    case ECHEC_ENREGISTREMENT = 'ECHEC_ENREGISTREMENT';
}
