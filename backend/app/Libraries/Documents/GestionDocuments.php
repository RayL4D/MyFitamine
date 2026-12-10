<?php

namespace App\Libraries\Documents;

/**
 * Façade de la partie Documents : seul point d'entrée du module.
 * Paramètres = identifiants et valeurs simples, aucune boucle ni condition :
 * tout le travail est délégué à ServiceDocuments.
 *
 * $fichier = ['nom' => nom d'origine, 'mime' => type détecté, 'taille' => octets, 'chemin' => fichier temporaire] ou null
 */
class GestionDocuments
{
    private ServiceDocuments $service;

    public function __construct()
    {
        $this->service = new ServiceDocuments(new DepotDocuments(), new VerificateurDocuments(), new CoffreFichiers());
    }

    // ----- Consultation -----

    /** Adhérent·es et groupes proposés dans « Connecté en tant que » (connexion simulée) */
    public function getAdherentsDemo(): array
    {
        return $this->service->adherentsDemo();
    }

    /** Documents que l'adhérent a le droit de voir : ['erreurs', 'donnees'] */
    public function getDocuments(int $idAdherent): array
    {
        return $this->service->lister($idAdherent);
    }

    /** Détail d'un document (versions, demandes en cours pour le responsable) : ['erreurs', 'donnees'] */
    public function getDocument(int $idAdherent, int $idDocument): array
    {
        return $this->service->detail($idAdherent, $idDocument);
    }

    /** Membres de l'espace sans droit à l'image (vérification avant de publier une photo) */
    public function getSansDroitImage(string $portee, ?int $idGroupe): array
    {
        return $this->service->sansDroitImage($portee, $idGroupe);
    }

    /** Fichier déchiffré : ['erreurs', 'version', 'contenu'] */
    public function telecharger(int $idAdherent, int $idDocument, ?int $numero): array
    {
        return $this->service->telecharger($idAdherent, $idDocument, $numero);
    }

    /** Demandes de suppression faites par l'adhérent, avec la réponse du bureau */
    public function getMesDemandes(int $idAdherent): array
    {
        return $this->service->mesDemandes($idAdherent);
    }

    /** Bureau : 'demandes' | 'corbeille' | 'journal' → ['erreurs', 'donnees'] */
    public function getBureau(int $idAdherent, string $quoi): array
    {
        return $this->service->lectureBureau($idAdherent, $quoi);
    }

    // ----- Actions : liste d'erreurs, vide si tout s'est bien passé -----

    /** @return Erreur[] Formats, 20 Mo, pas de données médicales, droit à l'image vérifié pour une photo */
    public function deposer(int $idAdherent, string $titre, string $portee, ?int $idGroupe, ?array $fichier,
        bool $officiel, string $typeOfficiel, bool $sansSante, bool $confirmationImage): array
    {
        return $this->service->deposer($idAdherent, $titre, $portee, $idGroupe, $fichier, $officiel, $typeOfficiel, $sansSante, $confirmationImage);
    }

    /** @return Erreur[] Bureau, responsable du groupe ou auteur ; les anciennes versions sont gardées */
    public function publierVersion(int $idAdherent, int $idDocument, ?array $fichier, string $commentaire, bool $sansSante, bool $confirmationImage): array
    {
        return $this->service->nouvelleVersion($idAdherent, $idDocument, $fichier, $commentaire, $sansSante, $confirmationImage);
    }

    /** @return Erreur[] Demande motivée (10 caractères min), traitée par le bureau sous 7 jours */
    public function demanderSuppression(int $idAdherent, int $idDocument, string $motif, string $explication): array
    {
        return $this->service->demander($idAdherent, $idDocument, $motif, $explication);
    }

    /** @return Erreur[] Le bureau refuse en expliquant pourquoi */
    public function refuserDemande(int $idAdherent, int $idDemande, string $reponse): array
    {
        return $this->service->refuser($idAdherent, $idDemande, $reponse);
    }

    /** @return Erreur[] Le bureau supprime le document (corbeille 30 jours) et donne le motif au demandeur */
    public function accepterDemande(int $idAdherent, int $idDemande, string $motif): array
    {
        return $this->service->supprimerSuiteDemande($idAdherent, $idDemande, $motif);
    }

    /** @return Erreur[] Le bureau clôt une demande dont le document a été corrigé */
    public function cloturerDemande(int $idAdherent, int $idDemande): array
    {
        return $this->service->cloturer($idAdherent, $idDemande);
    }

    /** @return Erreur[] Le bureau supprime un document sans demande, motif obligatoire */
    public function supprimerDocument(int $idAdherent, int $idDocument, string $motif): array
    {
        return $this->service->supprimerDirectement($idAdherent, $idDocument, $motif);
    }

    /** @return Erreur[] Seul le bureau restaure depuis la corbeille */
    public function restaurerDocument(int $idAdherent, int $idDocument): array
    {
        return $this->service->restaurer($idAdherent, $idDocument);
    }
}
