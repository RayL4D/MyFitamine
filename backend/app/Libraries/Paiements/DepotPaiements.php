<?php

namespace App\Libraries\Paiements;

use CodeIgniter\Database\BaseConnection;

/**
 * Accès à la base pour la partie Paiements : toutes les requêtes SQL sont ici.
 * Tables des Paiements : tarifs, cotisations, paiements, vue v_cotisations.
 * Socle commun (lecture seule) : vue_adherents.
 */
class DepotPaiements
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

    /** État de la cotisation de chaque adhérent actif */
    public function cotisations(): array
    {
        return $this->db->table('v_cotisations')->orderBy('nom')->orderBy('prenom')->get()->getResultArray();
    }

    /** Cotisation d'un adhérent (null si inconnu, parti ou sans cotisation) */
    public function cotisation(int $idAdherent): ?array
    {
        return $this->db->table('v_cotisations')->where('adherent_id', $idAdherent)->get()->getRowArray();
    }

    /** Reste à payer de chaque adhérent actif : [id adhérent => reste] */
    public function restes(): array
    {
        return array_map('floatval', array_column(
            $this->db->table('v_cotisations')->select('adherent_id, reste_a_payer')->get()->getResultArray(),
            'reste_a_payer',
            'adherent_id'
        ));
    }

    public function historique(int $idAdherent): array
    {
        return $this->db->table('paiements')->where('adherent_id', $idAdherent)
            ->orderBy('date_paiement', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
    }

    public function paiement(int $idPaiement): ?array
    {
        return $this->db->table('paiements')->where('id', $idPaiement)->get()->getRowArray();
    }

    /** Tous les paiements, du plus ancien au plus récent (export) */
    public function tousLesPaiements(): array
    {
        return $this->db->table('paiements')->orderBy('date_paiement')->orderBy('id')->get()->getResultArray();
    }

    /** Un paiement identique (même adhérent, même date, même montant) existe-t-il, en ignorant $sauf ? */
    public function existe(int $idAdherent, string $date, float $montant, ?int $sauf = null): bool
    {
        $builder = $this->db->table('paiements')
            ->where(['adherent_id' => $idAdherent, 'date_paiement' => $date, 'montant' => $montant]);
        if ($sauf !== null) {
            $builder->where('id !=', $sauf);
        }

        return $builder->countAllResults() > 0;
    }

    public function ajouter(int $idAdherent, string $date, float $montant, ?string $periode, string $origine, string $maintenant): bool
    {
        return $this->db->table('paiements')->insert([
            'adherent_id' => $idAdherent, 'date_paiement' => $date, 'montant' => $montant,
            'periode'     => $periode, 'origine' => $origine, 'created_at' => $maintenant, 'updated_at' => $maintenant,
        ]) !== false;
    }

    public function modifier(int $idPaiement, int $idAdherent, string $date, float $montant, ?string $periode, string $maintenant): bool
    {
        return $this->db->table('paiements')->where('id', $idPaiement)->update([
            'adherent_id' => $idAdherent, 'date_paiement' => $date, 'montant' => $montant,
            'periode'     => $periode, 'updated_at' => $maintenant,
        ]);
    }

    public function supprimer(int $idPaiement): bool
    {
        return $this->db->table('paiements')->where('id', $idPaiement)->delete() !== false;
    }
}
