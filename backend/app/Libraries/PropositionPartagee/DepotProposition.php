<?php
namespace App\Libraries\PropositionPartagee;
use CodeIgniter\Model;

class DepotProposition extends Model
{
    protected $db;
    public function __construct()
    {
        $this->db = db_connect(); //charger la base de données
    }

    //Permet de récupérer une proposition via son ID.
    public function get_proposition($numero)
    {
        $requete = "SELECT * FROM propositions WHERE id=?;";
        $resultat = $this->db->query($requete, [$numero]);
        return $resultat->getRow();
    }

    //Permet de récupérer le rôle d'un adhérent dans un groupe ('responsable', 'membre' ou null).
    public function get_role($groupe_id, $adherent_id)
    {
        $requete = "SELECT CASE
                    WHEN g.responsable_id = gm.adherent_id THEN 'responsable'
                    ELSE 'membre'
                END AS role
                FROM groupe_membres gm
                JOIN groupes g ON g.id = gm.groupe_id
                WHERE gm.groupe_id=? AND gm.adherent_id=?;";
        $resultat = $this->db->query($requete, [$groupe_id, $adherent_id]);
        $ligne = $resultat->getRow();
        return $ligne ? $ligne->role : null;
    }

    //Permet de récupérer l'état Yjs d'une proposition.
    public function get_contenu_yjs($numero)
    {
        $requete = "SELECT contenu_yjs FROM propositions WHERE id=?;";
        $resultat = $this->db->query($requete, [$numero]);
        return $resultat->getRow();
    }

    //Permet d'enregistrer l'état Yjs et le texte brut d'une proposition.
    public function enregistrer_contenu($numero, $yjs, $texte)
    {
        $requete = "UPDATE propositions SET contenu_yjs=?, texte=?, updated_at=NOW() WHERE id=?;";
        $this->db->query($requete, [$yjs, $texte, $numero]);
    }

    public function changer_etat($numero, $etat)
    {
        $requete = "UPDATE propositions SET etat=?, updated_at=NOW() WHERE id=?;";
        $this->db->query($requete, [$etat, $numero]);
    }
}
