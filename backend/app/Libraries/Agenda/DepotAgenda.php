<?php

namespace App\Libraries\Agenda;

use CodeIgniter\Database\BaseConnection;

/**
 * Accès à la base pour la partie Agenda : toutes les requêtes SQL sont ici.
 * Table de l'Agenda : evenements.
 * Socle commun (lecture seule) : vue_adherents, groupes, groupe_membres.
 */
class DepotAgenda
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** L'adhérent est-il actif et membre du bureau ? */
    public function estBureau(int $idAdherent): bool
    {
        return $this->db->table('vue_adherents')
            ->where(['id' => $idAdherent, 'est_bureau' => 1])->countAllResults() > 0;
    }

    /** Identifiants des groupes dont l'adhérent fait partie */
    public function groupesDe(int $idAdherent): array
    {
        return array_map('intval', array_column(
            $this->db->table('groupe_membres')->select('groupe_id')->where('adherent_id', $idAdherent)->get()->getResultArray(),
            'groupe_id'
        ));
    }

    public function groupes(): array
    {
        return $this->db->table('groupes')->select('id, nom, type')->orderBy('nom')->get()->getResultArray();
    }

    public function groupeExiste(int $idGroupe): bool
    {
        return $this->db->table('groupes')->where('id', $idGroupe)->countAllResults() > 0;
    }

    /**
     * Événements qui commencent entre deux dates (incluses).
     *
     * @param string[] $visibilites   visibilités montrées en entier (public, prive)
     * @param int[]    $groupes       groupes dont on montre aussi les événements « groupe »
     * @param bool     $tousLesGroupes vrai pour le bureau : tous les événements de groupe
     */
    public function evenements(string $debut, string $fin, array $visibilites, array $groupes, bool $tousLesGroupes): array
    {
        $builder = $this->db->table('evenements e')
            ->select('e.*, g.nom AS groupe')
            ->join('groupes g', 'g.id = e.groupe_id', 'left')
            ->where('e.debut >=', $debut . ' 00:00:00')
            ->where('e.debut <=', $fin . ' 23:59:59')
            ->groupStart()
            ->whereIn('e.visibilite', $visibilites);
        if ($tousLesGroupes) {
            $builder->orWhere('e.visibilite', 'groupe');
        } elseif ($groupes !== []) {
            $builder->orGroupStart()->where('e.visibilite', 'groupe')->whereIn('e.groupe_id', $groupes)->groupEnd();
        }

        return $builder->groupEnd()->orderBy('e.debut')->orderBy('e.id')->get()->getResultArray();
    }

    public function evenement(int $idEvenement): ?array
    {
        return $this->db->table('evenements')->where('id', $idEvenement)->get()->getRowArray();
    }

    /** @return int|null identifiant du nouvel événement, null en cas d'échec */
    public function ajouter(array $evenement): ?int
    {
        return $this->db->table('evenements')->insert($evenement) ? (int) $this->db->insertID() : null;
    }

    public function modifier(int $idEvenement, array $evenement): bool
    {
        return $this->db->table('evenements')->where('id', $idEvenement)->update($evenement);
    }

    public function annuler(int $idEvenement, string $maintenant): bool
    {
        return $this->db->table('evenements')->where('id', $idEvenement)->update(['est_annule' => 1, 'updated_at' => $maintenant]);
    }
}
