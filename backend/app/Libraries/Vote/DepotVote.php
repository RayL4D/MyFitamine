<?php

namespace App\Libraries\Vote;

use CodeIgniter\Database\BaseConnection;

/**
 * Accès à la base pour la partie Vote : toutes les requêtes SQL sont ici.
 * Tables du Vote : parametres_association, votes, votants_autorises, bulletins.
 * Socle commun (lecture seule) : vue_adherents, groupes, groupe_membres.
 */
class DepotVote
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    // ----- Paramètres de l'association -----

    public function parametres(): array
    {
        return $this->db->table('parametres_association')->orderBy('id')->get(1)->getRowArray();
    }

    public function modifierParametres(int $quorumNum, int $quorumDen, int $majoriteNum, int $majoriteDen, string $maintenant): void
    {
        $id = (int) $this->parametres()['id'];
        $this->db->table('parametres_association')->where('id', $id)->update([
            'quorum_num'   => $quorumNum,
            'quorum_den'   => $quorumDen,
            'majorite_num' => $majoriteNum,
            'majorite_den' => $majoriteDen,
            'updated_at'   => $maintenant,
        ]);
    }

    // ----- Adhérent·es et groupes (socle commun) -----

    /** Adhérent·e actif·ve (null si inconnu·e ou a quitté l'association) */
    public function adherent(int $idAdherent): ?array
    {
        return $this->db->table('vue_adherents')->where('id', $idAdherent)->get()->getRowArray();
    }

    /** Tous les adhérent·es actif·ves, avec le nombre de groupes dont ils sont responsables */
    public function adherentsActifs(): array
    {
        return $this->db->table('vue_adherents a')
            ->select('a.id, a.prenom, a.nom, a.age, a.est_bureau')
            ->select('(SELECT COUNT(*) FROM groupes g WHERE g.responsable_id = a.id) AS nb_groupes_responsable', false)
            ->orderBy('a.id')
            ->get()->getResultArray();
    }

    public function groupesResponsable(int $idAdherent): array
    {
        return $this->db->table('groupes')
            ->select('id, nom')
            ->where('responsable_id', $idAdherent)
            ->orderBy('nom')
            ->get()->getResultArray();
    }

    public function estResponsable(int $idGroupe, int $idAdherent): bool
    {
        return $this->db->table('groupes')
            ->where(['id' => $idGroupe, 'responsable_id' => $idAdherent])
            ->countAllResults() === 1;
    }

    /**
     * Adhérent·es concerné·es par un vote, avec leur âge à la date de début :
     * tout le monde (association) ou les membres du groupe.
     *
     * @return array<array{id: string, age: string}>
     */
    public function candidats(string $portee, ?int $idGroupe, string $dateDebut): array
    {
        $requete = $this->db->table('vue_adherents a')
            ->select('a.id')
            ->select('TIMESTAMPDIFF(YEAR, a.date_naissance, ' . $this->db->escape($dateDebut) . ') AS age', false)
            ->orderBy('a.id');

        if ($portee === 'groupe') {
            $requete->join('groupe_membres m', 'm.adherent_id = a.id')->where('m.groupe_id', (int) $idGroupe);
        }

        return $requete->get()->getResultArray();
    }

    /** Âge d'un·e adhérent·e à une date donnée */
    public function ageA(int $idAdherent, string $date): ?int
    {
        $ligne = $this->db->table('vue_adherents')
            ->select('TIMESTAMPDIFF(YEAR, date_naissance, ' . $this->db->escape($date) . ') AS age', false)
            ->where('id', $idAdherent)
            ->get()->getRowArray();

        return $ligne === null ? null : (int) $ligne['age'];
    }

    // ----- Votes -----

    public function vote(int $idVote): ?array
    {
        return $this->db->table('votes')->where('id', $idVote)->get()->getRowArray();
    }

    public function votant(int $idVote, int $idAdherent): ?array
    {
        return $this->db->table('votants_autorises')
            ->where(['vote_id' => $idVote, 'adherent_id' => $idAdherent])
            ->get()->getRowArray();
    }

    /**
     * Votes visibles par l'adhérent·e : ceux de l'association + ceux de ses groupes,
     * avec les compteurs et sa propre situation (autorisé·e, a voté).
     */
    public function votesVisibles(int $idAdherent): array
    {
        $id = (int) $idAdherent;

        return $this->db->table('votes v')
            ->select('v.*, g.nom AS groupe_nom, c.prenom AS createur_prenom, c.nom AS createur_nom')
            ->select('(SELECT COUNT(*) FROM votants_autorises x WHERE x.vote_id = v.id) AS nb_autorises', false)
            ->select('(SELECT COUNT(*) FROM votants_autorises x WHERE x.vote_id = v.id AND x.a_vote = 1) AS nb_participants', false)
            ->select("(SELECT COUNT(*) FROM bulletins b WHERE b.vote_id = v.id AND b.choix = 'pour') AS nb_pour", false)
            ->select("(SELECT COUNT(*) FROM bulletins b WHERE b.vote_id = v.id AND b.choix = 'contre') AS nb_contre", false)
            ->select('moi.adherent_id AS moi_autorise, moi.a_vote AS moi_a_vote, moi.date_vote AS moi_date_vote')
            ->join('groupes g', 'g.id = v.groupe_id', 'left')
            ->join('adherents c', 'c.id = v.cree_par')
            ->join('votants_autorises moi', "moi.vote_id = v.id AND moi.adherent_id = {$id}", 'left', false)
            ->groupStart()
                ->where('v.portee', 'association')
                ->orWhere("v.groupe_id IN (SELECT groupe_id FROM groupe_membres WHERE adherent_id = {$id})", null, false)
            ->groupEnd()
            ->orderBy('v.date_debut', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Crée le vote et sa liste figée de votants, en une seule transaction.
     *
     * @return int|null identifiant du vote, null en cas d'échec
     */
    public function ajouterVote(array $vote, array $idsVotants): ?int
    {
        $this->db->transStart();
        $this->db->table('votes')->insert($vote);
        $idVote = (int) $this->db->insertID();
        $this->db->table('votants_autorises')->insertBatch(array_map(
            static fn (int $idAdherent) => ['vote_id' => $idVote, 'adherent_id' => $idAdherent, 'a_vote' => false, 'date_vote' => null],
            $idsVotants
        ));
        $this->db->transComplete();

        return $this->db->transStatus() ? $idVote : null;
    }

    /**
     * Marque « a voté » et dépose un bulletin anonyme, tout ou rien.
     * La condition a_vote = 0 empêche un double vote si deux requêtes arrivent en même temps.
     *
     * @return bool false si l'adhérent·e avait déjà voté ou si l'enregistrement a échoué
     */
    public function enregistrerBulletin(int $idVote, int $idAdherent, string $choix, string $maintenant): bool
    {
        $this->db->transBegin();

        $this->db->table('votants_autorises')
            ->where(['vote_id' => $idVote, 'adherent_id' => $idAdherent, 'a_vote' => 0])
            ->update(['a_vote' => true, 'date_vote' => $maintenant]);
        if ($this->db->affectedRows() !== 1) {
            $this->db->transRollback();

            return false;
        }

        $this->db->table('bulletins')->insert(['vote_id' => $idVote, 'choix' => $choix]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }
        $this->db->transCommit();

        return true;
    }

    // ----- Horloge système -----

    /** Votes « à venir » dont la date de début est atteinte (et la date de fin pas encore) */
    public function votesAOuvrir(string $maintenant): array
    {
        return $this->db->table('votes')
            ->select('id, titre')
            ->where('etat', 'a_venir')
            ->where('date_debut <=', $maintenant)
            ->where('date_fin >', $maintenant)
            ->get()->getResultArray();
    }

    public function ouvrir(array $idsVotes, string $maintenant): void
    {
        if ($idsVotes === []) {
            return;
        }
        $this->db->table('votes')
            ->whereIn('id', $idsVotes)
            ->update(['etat' => 'ouvert', 'updated_at' => $maintenant]);
    }

    /** Votes pas encore clôturés dont la date de fin est passée */
    public function votesACloturer(string $maintenant): array
    {
        return $this->db->table('votes')
            ->whereIn('etat', ['a_venir', 'ouvert'])
            ->where('date_fin <=', $maintenant)
            ->get()->getResultArray();
    }

    /** Nombre de votants autorisés, de participants et de bulletins « pour » / « contre » */
    public function comptes(int $idVote): array
    {
        return [
            'autorises'    => $this->db->table('votants_autorises')->where('vote_id', $idVote)->countAllResults(),
            'participants' => $this->db->table('votants_autorises')->where(['vote_id' => $idVote, 'a_vote' => 1])->countAllResults(),
            'pour'         => $this->db->table('bulletins')->where(['vote_id' => $idVote, 'choix' => 'pour'])->countAllResults(),
            'contre'       => $this->db->table('bulletins')->where(['vote_id' => $idVote, 'choix' => 'contre'])->countAllResults(),
        ];
    }

    /** Fixe l'état final ; la condition sur l'état évite de clôturer deux fois */
    public function cloturer(int $idVote, string $etat, string $maintenant): bool
    {
        $this->db->table('votes')
            ->where('id', $idVote)
            ->whereIn('etat', ['a_venir', 'ouvert'])
            ->update(['etat' => $etat, 'updated_at' => $maintenant]);

        return $this->db->affectedRows() === 1;
    }
}
