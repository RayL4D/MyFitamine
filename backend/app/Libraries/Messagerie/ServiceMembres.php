<?php

namespace App\Libraries\Messagerie;

/**
 * Composition des conversations (EX-MSG-01 et 02) : création des canaux,
 * modérateur·rices, ajout et retrait de membres, départ.
 * Après chaque changement, les membres concernés rechargent leur liste (Pusher « adherent-{id} »).
 */
class ServiceMembres
{
    public function __construct(
        private DepotMessagerie $depot,
        private VerificateurMessagerie $verificateur,
        private DiffuseurPusher $diffuseur
    ) {
    }

    /**
     * Canal par défaut d'un groupe du club, créé à la création du groupe par un membre du bureau.
     * @param int[] $idsMembres     membres du canal
     * @param int[] $idsModerateurs parmi eux, au moins un·e modérateur·rice
     * @return array{erreurs: Erreur[], id: int|null}
     */
    public function creerCanal(int $idCreateur, string $nom, array $idsMembres, array $idsModerateurs, ?int $idGroupe): array
    {
        $membres     = array_values(array_unique(array_map('intval', $idsMembres)));
        $moderateurs = array_values(array_unique(array_map('intval', $idsModerateurs)));
        $erreurs     = $this->verificateur->verifierCreationCanal(
            $this->depot->adherent($idCreateur), $nom, $membres, $moderateurs,
            $this->depot->adherentsExistants($membres), $idGroupe === null ? null : $this->depot->groupe($idGroupe), $idGroupe);

        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'id' => null];
        }

        $id = $this->depot->creerCanal(trim($nom), $membres, $moderateurs, $idGroupe);
        $this->diffuseur->conversationCreee($id, $membres);

        return ['erreurs' => [], 'id' => $id];
    }

    /** Un·e modérateur·rice du canal nomme un·e autre membre modérateur·rice */
    public function nommerModerateur(int $idDemandeur, int $idConversation, int $idAdherent): array
    {
        $erreurs = $this->verificateur->verifierNomination(
            $this->depot->conversation($idConversation),
            $this->depot->participation($idConversation, $idDemandeur),
            $this->depot->participation($idConversation, $idAdherent),
            $this->depot->adherent($idAdherent)
        );

        if ($erreurs === []) {
            $this->depot->nommerModerateur($idConversation, $idAdherent);
            $this->prevenirMembres($idConversation, []);
        }

        return $erreurs;
    }

    /** Groupe de discussion : n'importe quel membre ajoute quelqu'un */
    public function ajouterMembre(int $idDemandeur, int $idConversation, int $idAdherent): array
    {
        $erreurs = $this->verificateur->verifierAjout(
            $this->depot->conversation($idConversation),
            $this->depot->participation($idConversation, $idDemandeur),
            $this->depot->adherent($idAdherent),
            $this->depot->participation($idConversation, $idAdherent)
        );

        if ($erreurs === []) {
            $this->depot->ajouterParticipation($idConversation, $idAdherent);
            $this->prevenirMembres($idConversation, []);
        }

        return $erreurs;
    }

    /** Groupe de discussion : n'importe quel membre retire quelqu'un */
    public function retirerMembre(int $idDemandeur, int $idConversation, int $idAdherent): array
    {
        $erreurs = $this->verificateur->verifierRetrait(
            $this->depot->conversation($idConversation),
            $this->depot->participation($idConversation, $idDemandeur),
            $this->depot->participation($idConversation, $idAdherent)
        );

        if ($erreurs === []) {
            $this->depot->retirerParticipation($idConversation, $idAdherent);
            $this->prevenirMembres($idConversation, [$idAdherent]);
        }

        return $erreurs;
    }

    /** Canal ou groupe : chacun·e peut partir à tout moment */
    public function quitter(int $idAdherent, int $idConversation): array
    {
        $erreurs = $this->verificateur->verifierDepart($this->depot->participation($idConversation, $idAdherent));

        if ($erreurs === []) {
            $this->depot->retirerParticipation($idConversation, $idAdherent);
            $this->prevenirMembres($idConversation, [$idAdherent]);
        }

        return $erreurs;
    }

    /** Membres actuels (et anciens, s'il y en a) rechargent leur liste de conversations */
    private function prevenirMembres(int $idConversation, array $idsEnPlus): void
    {
        $this->diffuseur->conversationCreee($idConversation, [...$this->depot->idsMembres($idConversation), ...$idsEnPlus]);
    }
}
