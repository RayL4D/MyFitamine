<?php

namespace App\Libraries\Documents;

/** Type d'erreur (ce qui ne va pas) */
enum TypeErreur: string
{
    case ADHERENT_INCONNU        = 'ADHERENT_INCONNU';
    case DOCUMENT_INCONNU        = 'DOCUMENT_INCONNU';
    case VERSION_INCONNUE        = 'VERSION_INCONNUE';
    case DEMANDE_INCONNUE        = 'DEMANDE_INCONNUE';
    case ACCES_REFUSE            = 'ACCES_REFUSE';
    case PAS_BUREAU              = 'PAS_BUREAU';
    case PAS_GESTIONNAIRE        = 'PAS_GESTIONNAIRE';
    case PAS_MEMBRE_GROUPE       = 'PAS_MEMBRE_GROUPE';
    case PORTEE_INVALIDE         = 'PORTEE_INVALIDE';
    case TITRE_VIDE              = 'TITRE_VIDE';
    case FICHIER_ABSENT          = 'FICHIER_ABSENT';
    case FORMAT_REFUSE           = 'FORMAT_REFUSE';
    case FICHIER_TROP_LOURD      = 'FICHIER_TROP_LOURD';
    case DONNEES_MEDICALES       = 'DONNEES_MEDICALES';
    case DROIT_IMAGE_NON_VERIFIE = 'DROIT_IMAGE_NON_VERIFIE';
    case OFFICIEL_RESERVE        = 'OFFICIEL_RESERVE';
    case COMMENTAIRE_VIDE        = 'COMMENTAIRE_VIDE';
    case MOTIF_INVALIDE          = 'MOTIF_INVALIDE';
    case EXPLICATION_TROP_COURTE = 'EXPLICATION_TROP_COURTE';
    case DEMANDE_DEJA_FAITE      = 'DEMANDE_DEJA_FAITE';
    case DEMANDE_DEJA_TRAITEE    = 'DEMANDE_DEJA_TRAITEE';
    case REPONSE_TROP_COURTE     = 'REPONSE_TROP_COURTE';
}
