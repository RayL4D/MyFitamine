<?php

namespace App\Libraries\Paiements;

/** Type d'erreur (ce qui ne va pas) */
enum TypeErreur: string
{
    case PAS_BUREAU           = 'PAS_BUREAU';
    case ADHERENT_INCONNU     = 'ADHERENT_INCONNU';
    case PAIEMENT_INCONNU     = 'PAIEMENT_INCONNU';
    case DATE_INVALIDE        = 'DATE_INVALIDE';
    case MONTANT_INVALIDE     = 'MONTANT_INVALIDE';
    case PERIODE_INVALIDE     = 'PERIODE_INVALIDE';
    case DEPASSEMENT          = 'DEPASSEMENT';
    case DOUBLON              = 'DOUBLON';
    case FICHIER_INVALIDE     = 'FICHIER_INVALIDE';
    case ECHEC_ENREGISTREMENT = 'ECHEC_ENREGISTREMENT';
}
