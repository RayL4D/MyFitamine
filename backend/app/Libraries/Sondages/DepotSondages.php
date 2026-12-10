<?php

namespace App\Libraries\Sondages;

use Config\Database;

/**
 * Accès aux données des sondages : toutes les requêtes SQL du module sont ici.
 * Les droits (membre, modérateur·rice) se lisent avec DepotMessagerie::participation().
 */
class DepotSondages
{
    private $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /** Sondages d'une conversation, du plus ancien au plus récent */
    public function sondagesDe(int $idConversation): array
    {
        return $this->requeteSondages()
            ->where('s.conversation_id', $idConversation)
            ->orderBy('s.created_at')
            ->get()->getResultArray();
    }

    /** Un sondage (null s'il n'existe pas) */
    public function sondage(int $idSondage): ?array
    {
        return $this->requeteSondages()->where('s.id', $idSondage)->get()->getRowArray();
    }

    /** Réponses possibles de plusieurs sondages, avec le nombre de personnes qui les ont choisies */
    public function options(array $idsSondages): array
    {
        if ($idsSondages === []) {
            return [];
        }

        return $this->db->table('sondage_options o')
            ->select('o.id, o.sondage_id, o.libelle, o.position, COUNT(r.adherent_id) AS nb_reponses')
            ->join('sondage_reponses r', 'r.sondage_option_id = o.id', 'left')
            ->whereIn('o.sondage_id', $idsSondages)
            ->groupBy('o.id, o.sondage_id, o.libelle, o.position')
            ->orderBy('o.sondage_id, o.position')
            ->get()->getResultArray();
    }

    /** Une réponse possible (null si elle n'existe pas) */
    public function option(int $idOption): ?array
    {
        return $this->db->table('sondage_options')->where('id', $idOption)->get()->getRowArray();
    }

    /** Réponses d'un·e adhérent·e : [id du sondage => id de l'option choisie] */
    public function reponsesDe(int $idAdherent, array $idsSondages): array
    {
        if ($idsSondages === []) {
            return [];
        }

        $lignes = $this->db->table('sondage_reponses')
            ->select('sondage_id, sondage_option_id')
            ->where('adherent_id', $idAdherent)
            ->whereIn('sondage_id', $idsSondages)
            ->get()->getResultArray();

        return array_column($lignes, 'sondage_option_id', 'sondage_id');
    }

    public function aRepondu(int $idSondage, int $idAdherent): bool
    {
        return $this->db->table('sondage_reponses')
            ->where(['sondage_id' => $idSondage, 'adherent_id' => $idAdherent])
            ->countAllResults() > 0;
    }

    /** Enregistre le sondage et ses réponses possibles en une seule transaction ; renvoie son id */
    public function ajouterSondage(int $idConversation, int $idAuteur, string $question, array $libelles, string $dateFin): int
    {
        $this->db->transStart();

        $this->db->table('sondages')->insert([
            'conversation_id' => $idConversation,
            'auteur_id'       => $idAuteur,
            'question'        => $question,
            'date_fin'        => $dateFin,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $idSondage = (int) $this->db->insertID();

        $options = array_map(
            static fn (string $libelle, int $i) => ['sondage_id' => $idSondage, 'libelle' => $libelle, 'position' => $i + 1],
            $libelles,
            array_keys($libelles)
        );
        $this->db->table('sondage_options')->insertBatch($options);

        $this->db->transComplete();

        return $idSondage;
    }

    /**
     * Enregistre une réponse. Renvoie false si la personne avait déjà répondu
     * (la clé primaire sondage_id + adherent_id l'empêche, même si deux clics arrivent en même temps).
     */
    public function ajouterReponse(int $idSondage, int $idAdherent, int $idOption): bool
    {
        $this->db->table('sondage_reponses')->ignore(true)->insert([
            'sondage_id'        => $idSondage,
            'adherent_id'       => $idAdherent,
            'sondage_option_id' => $idOption,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        return $this->db->affectedRows() === 1;
    }

    /** Base commune : sondage + nom de l'auteur·rice + nombre de membres et de réponses */
    private function requeteSondages()
    {
        return $this->db->table('sondages s')
            ->select("s.id, s.conversation_id, s.auteur_id, CONCAT(a.prenom, ' ', a.nom) AS auteur,
                      s.question, s.date_fin, s.created_at,
                      (SELECT COUNT(*) FROM participations p WHERE p.conversation_id = s.conversation_id) AS nb_membres,
                      (SELECT COUNT(*) FROM sondage_reponses r WHERE r.sondage_id = s.id) AS nb_reponses", false)
            ->join('adherents a', 'a.id = s.auteur_id');
    }
}
