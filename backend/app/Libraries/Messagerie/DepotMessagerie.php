<?php

namespace App\Libraries\Messagerie;

use Config\Database;

/**
 * Accès aux données de la messagerie (rôle de l'AnnuaireConversations du diagramme).
 * Toutes les requêtes SQL du module sont ici.
 */
class DepotMessagerie
{
    private $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Conversations d'un·e adhérent·e, avec son rôle dans chacune, le nombre de membres
     * et de modérateur·rices, et l'aperçu du dernier message (les plus récentes d'abord)
     */
    public function conversationsDe(int $idAdherent): array
    {
        return $this->db->table('participations p')
            ->select("c.id, c.nom, c.type, c.est_annonces, p.est_moderateur, p.notifications_actives,
                      (SELECT COUNT(*) FROM participations x WHERE x.conversation_id = c.id) AS nb_membres,
                      (SELECT COUNT(*) FROM participations x WHERE x.conversation_id = c.id AND x.est_moderateur) AS nb_moderateurs,
                      d.id AS dernier_id, d.auteur_id AS dernier_auteur_id, d.date_envoi AS dernier_date,
                      IF(d.supprime, 'Message supprimé', d.texte) AS dernier_texte,
                      CONCAT(da.prenom, ' ', da.nom) AS dernier_auteur,
                      (SELECT COUNT(*) FROM messages n WHERE n.conversation_id = c.id AND n.id > COALESCE(p.dernier_lu_id, 0)
                         AND n.auteur_id <> p.adherent_id AND NOT n.supprime) AS non_lus", false)
            ->join('conversations c', 'c.id = p.conversation_id')
            ->join('messages d', 'd.id = (SELECT MAX(m2.id) FROM messages m2 WHERE m2.conversation_id = c.id)', 'left', false)
            ->join('adherents da', 'da.id = d.auteur_id', 'left')
            ->where('p.adherent_id', $idAdherent)
            ->orderBy('d.date_envoi', 'DESC')
            ->orderBy('c.nom')
            ->get()->getResultArray();
    }

    /** Messages d'une conversation ; un message supprimé (ou cité) affiche « Message supprimé » */
    public function messages(int $idConversation): array
    {
        return $this->db->table('messages m')
            ->select("m.id, m.auteur_id, CONCAT(a.prenom, ' ', a.nom) AS auteur,
                      IF(m.supprime, 'Message supprimé', m.texte) AS texte,
                      m.supprime, m.date_envoi, m.message_cite_id,
                      IF(c.supprime, 'Message supprimé', c.texte) AS texte_cite,
                      CONCAT(ac.prenom, ' ', ac.nom) AS auteur_cite,
                      COALESCE(pa.est_moderateur, 0) AS auteur_moderateur", false)
            ->join('adherents a', 'a.id = m.auteur_id')
            ->join('participations pa', 'pa.conversation_id = m.conversation_id AND pa.adherent_id = m.auteur_id', 'left')
            ->join('messages c', 'c.id = m.message_cite_id', 'left')
            ->join('adherents ac', 'ac.id = c.auteur_id', 'left')
            ->where('m.conversation_id', $idConversation)
            ->orderBy('m.date_envoi')
            ->get()->getResultArray();
    }

    /** Participation d'un·e adhérent·e à une conversation (null si non membre), avec le type de conversation */
    public function participation(int $idConversation, int $idAdherent): ?array
    {
        return $this->db->table('participations p')
            ->select('p.*, c.type')
            ->join('conversations c', 'c.id = p.conversation_id')
            ->where(['p.conversation_id' => $idConversation, 'p.adherent_id' => $idAdherent])
            ->get()->getRowArray();
    }

    /** Un message brut (null s'il n'existe pas) */
    public function message(int $idMessage): ?array
    {
        return $this->db->table('messages')->where('id', $idMessage)->get()->getRowArray();
    }

    /** Un message mis en forme comme dans messages() (pour l'envoyer en temps réel) */
    public function messageAffiche(int $idMessage): ?array
    {
        $message = $this->message($idMessage);
        $liste   = $message ? $this->messages((int) $message['conversation_id']) : [];
        $trouves = array_values(array_filter($liste, static fn ($m) => (int) $m['id'] === $idMessage));

        return $trouves[0] ?? null;
    }

    public function ajouterMessage(int $idConversation, int $idAuteur, string $texte, ?int $idCite): int
    {
        $this->db->table('messages')->insert([
            'conversation_id' => $idConversation,
            'auteur_id'       => $idAuteur,
            'texte'           => $texte,
            'message_cite_id' => $idCite,
            'date_envoi'      => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function marquerSupprime(int $idMessage): void
    {
        $this->db->table('messages')->where('id', $idMessage)->update(['supprime' => true]);
    }

    /** Une conversation (null si elle n'existe pas) */
    public function conversation(int $idConversation): ?array
    {
        return $this->db->table('conversations')->where('id', $idConversation)->get()->getRowArray();
    }

    /** Un·e adhérent·e encore dans l'association (null sinon) */
    public function adherent(int $idAdherent): ?array
    {
        return $this->db->table('adherents')->where(['id' => $idAdherent, 'deleted_at' => null])->get()->getRowArray();
    }

    // ---------- Notifications push (EX-MSG-03) ----------

    /** Active ou coupe les notifications d'une conversation pour un·e adhérent·e */
    public function changerNotifications(int $idConversation, int $idAdherent, bool $actives): void
    {
        $this->db->table('participations')
            ->where(['conversation_id' => $idConversation, 'adherent_id' => $idAdherent])
            ->update(['notifications_actives' => $actives]);
    }

    // ---------- Création d'un groupe de discussion ----------

    /** Adhérent·es que l'on peut ajouter à un groupe (hors comptes supprimés) */
    public function adherents(): array
    {
        return $this->db->table('adherents')->select('id, prenom, nom, est_bureau')
            ->where('deleted_at', null)->orderBy('prenom')->orderBy('nom')
            ->get()->getResultArray();
    }

    /** Groupes du club avec leurs membres, pour pré-remplir un nouveau canal */
    public function groupes(): array
    {
        $groupes = $this->db->table('groupes')->select('id, nom, type, responsable_id')->orderBy('nom')->get()->getResultArray();
        $membres = $this->db->table('groupe_membres')->select('groupe_id, adherent_id')->get()->getResultArray();

        return array_map(static fn (array $g) => [...$g, 'membres' => array_map('intval', array_column(
            array_filter($membres, static fn (array $m) => (int) $m['groupe_id'] === (int) $g['id']), 'adherent_id'))], $groupes);
    }

    public function groupe(int $idGroupe): ?array
    {
        return $this->db->table('groupes')->where('id', $idGroupe)->get()->getRowArray();
    }

    /** Membres d'une conversation (rôle compris), pour le panneau « Membres » */
    public function membres(int $idConversation): array
    {
        return $this->db->table('participations p')
            ->select('a.id, a.prenom, a.nom, a.est_bureau, p.est_moderateur')
            ->join('adherents a', 'a.id = p.adherent_id')
            ->where('p.conversation_id', $idConversation)
            ->orderBy('p.est_moderateur', 'DESC')->orderBy('a.prenom')->orderBy('a.nom')
            ->get()->getResultArray();
    }

    /** @return int[] */
    public function idsMembres(int $idConversation): array
    {
        return array_map('intval', array_column(
            $this->db->table('participations')->select('adherent_id')->where('conversation_id', $idConversation)->get()->getResultArray(), 'adherent_id'));
    }

    public function creerCanal(string $nom, array $idsMembres, array $idsModerateurs, ?int $idGroupe): int
    {
        $this->db->transStart();
        $this->db->table('conversations')->insert(['nom' => $nom, 'type' => 'canal', 'groupe_id' => $idGroupe]);
        $id = (int) $this->db->insertID();
        $this->db->table('participations')->insertBatch(array_map(static fn (int $idAdherent) => [
            'conversation_id' => $id, 'adherent_id' => $idAdherent, 'est_moderateur' => in_array($idAdherent, $idsModerateurs, true),
        ], $idsMembres));
        $this->db->transComplete();

        return $id;
    }

    public function nommerModerateur(int $idConversation, int $idAdherent): void
    {
        $this->db->table('participations')->where(['conversation_id' => $idConversation, 'adherent_id' => $idAdherent])->update(['est_moderateur' => true]);
    }

    /** Le nouveau membre arrive « à jour » : les anciens messages ne comptent pas comme non lus */
    public function ajouterParticipation(int $idConversation, int $idAdherent): void
    {
        $dernier = $this->db->table('messages')->selectMax('id')->where('conversation_id', $idConversation)->get()->getRow('id');
        $this->db->table('participations')->insert([
            'conversation_id' => $idConversation, 'adherent_id' => $idAdherent, 'est_moderateur' => false, 'dernier_lu_id' => $dernier,
        ]);
    }

    public function retirerParticipation(int $idConversation, int $idAdherent): void
    {
        $this->db->table('participations')->where(['conversation_id' => $idConversation, 'adherent_id' => $idAdherent])->delete();
    }

    /** @param int[] $ids @return int[] ceux qui existent */
    public function adherentsExistants(array $ids): array
    {
        return $ids === [] ? [] : array_map('intval', array_column(
            $this->db->table('adherents')->select('id')->whereIn('id', $ids)->where('deleted_at', null)->get()->getResultArray(), 'id'));
    }

    /** Crée le groupe et ses participations ; renvoie l'identifiant de la conversation */
    public function creerGroupe(string $nom, array $idsParticipants): int
    {
        $this->db->transStart();
        $this->db->table('conversations')->insert(['nom' => $nom, 'type' => 'groupe']);
        $id = (int) $this->db->insertID();
        $this->db->table('participations')->insertBatch(array_map(static fn (int $idAdherent) => [
            'conversation_id' => $id, 'adherent_id' => $idAdherent, 'est_moderateur' => false,
        ], $idsParticipants));
        $this->db->transComplete();

        return $id;
    }

    /** Tous les messages actuels de la conversation deviennent lus pour cet·te adhérent·e */
    public function marquerLu(int $idConversation, int $idAdherent): void
    {
        $dernier = $this->db->table('messages')->selectMax('id')->where('conversation_id', $idConversation)->get()->getRow('id');
        $this->db->table('participations')
            ->where(['conversation_id' => $idConversation, 'adherent_id' => $idAdherent])
            ->update(['dernier_lu_id' => $dernier]);
    }

    /** Enregistre l'abonnement d'un appareil ; un appareil déjà connu passe à l'adhérent·e connecté·e */
    public function enregistrerAbonnement(int $idAdherent, string $endpoint, string $p256dh, string $auth): void
    {
        $this->db->table('abonnements_push')->where('endpoint', $endpoint)->delete();
        $this->db->table('abonnements_push')->insert([
            'adherent_id' => $idAdherent,
            'endpoint'    => $endpoint,
            'p256dh'      => $p256dh,
            'auth'        => $auth,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function supprimerAbonnement(string $endpoint): void
    {
        $this->db->table('abonnements_push')->where('endpoint', $endpoint)->delete();
    }

    /** Appareils à prévenir : membres de la conversation, sauf l'auteur·rice, notifications activées */
    public function abonnementsAPrevenir(int $idConversation, int $idAuteur): array
    {
        return $this->db->table('participations p')
            ->select('ab.endpoint, ab.p256dh, ab.auth')
            ->join('abonnements_push ab', 'ab.adherent_id = p.adherent_id')
            ->where('p.conversation_id', $idConversation)
            ->where('p.adherent_id !=', $idAuteur)
            ->where('p.notifications_actives', true)
            ->get()->getResultArray();
    }
}
