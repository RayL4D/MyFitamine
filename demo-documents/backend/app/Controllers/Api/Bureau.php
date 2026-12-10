<?php

namespace App\Controllers\Api;

use App\Libraries\CurrentUser;

/**
 * Espace bureau : toutes les méthodes sont réservées au bureau.
 */
class Bureau extends BaseApi
{
    private function demande(int $id): ?array
    {
        return $this->svc->requeteDemandes()->where('d.id', $id)->get()->getRowArray();
    }

    // GET /api/bureau/demandes
    public function demandes()
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Réservé au bureau');
        }
        $rows = $this->svc->requeteDemandes()->get()->getResultArray();

        return $this->respond(array_map([$this->svc, 'formatDemande'], $rows));
    }

    // POST /api/bureau/demandes/3/refuser (JSON : reponse)
    public function refuser(int $id)
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Réservé au bureau');
        }
        $d = $this->demande($id);
        if (! $d || $d['statut'] !== 'en_attente') {
            return $this->erreur('Cette demande ne peut plus être refusée');
        }

        $reponse = trim($this->donnees()['reponse'] ?? '');
        if (mb_strlen($reponse) < 10) {
            return $this->erreur('Explique le refus (10 caractères minimum)');
        }

        $this->db->table('demandes_suppression')->where('id', $id)->update([
            'statut' => 'refusee', 'reponse' => $reponse,
            'traitee_par' => CurrentUser::id(), 'traitee_le' => $this->maintenant(),
        ]);
        $this->svc->log((int) $d['document_id'], $d['doc_titre'], 'Demande refusée');

        return $this->respond(['ok' => true]);
    }

    // POST /api/bureau/demandes/3/supprimer (JSON : reponse = motif de la suppression, envoyé au demandeur)
    public function supprimer(int $id)
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Réservé au bureau');
        }
        $d = $this->demande($id);
        if (! $d || ! in_array($d['statut'], ['en_attente', 'corrigee'], true)) {
            return $this->erreur('Cette demande est déjà traitée');
        }

        $motif = trim($this->donnees()['reponse'] ?? '');
        if (mb_strlen($motif) < 10) {
            return $this->erreur('Explique pourquoi le document est supprimé (10 caractères minimum)');
        }

        $docId = (int) $d['document_id'];
        $this->db->table('documents')->where('id', $docId)->update(['deleted_at' => $this->maintenant()]);
        // Toutes les demandes en cours sur ce document reçoivent le motif du bureau
        $this->svc->fermerDemandes($docId, 'acceptee', $motif);
        $this->svc->log($docId, $d['doc_titre'], "Mis à la corbeille : {$motif}");

        return $this->respond(['ok' => true]);
    }

    // POST /api/bureau/demandes/3/cloturer (demande « corrigée »)
    public function cloturer(int $id)
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Réservé au bureau');
        }
        $d = $this->demande($id);
        if (! $d || $d['statut'] !== 'corrigee') {
            return $this->erreur('Seule une demande corrigée peut être clôturée');
        }

        $this->db->table('demandes_suppression')->where('id', $id)->update([
            'statut' => 'cloturee', 'reponse' => trim(($d['reponse'] ?? '') . ' Demande clôturée par le bureau.'),
            'traitee_par' => CurrentUser::id(), 'traitee_le' => $this->maintenant(),
        ]);
        $this->svc->log((int) $d['document_id'], $d['doc_titre'], 'Demande clôturée (version corrigée)');

        return $this->respond(['ok' => true]);
    }

    // GET /api/bureau/corbeille
    public function corbeille()
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Réservé au bureau');
        }
        $rows = $this->db->table('documents')->where('deleted_at IS NOT NULL')->orderBy('deleted_at', 'DESC')->get()->getResultArray();

        return $this->respond(array_map(static fn ($d) => [
            'id'              => (int) $d['id'],
            'titre'           => $d['titre'],
            'dateSuppression' => substr($d['deleted_at'], 0, 10),
        ], $rows));
    }

    // POST /api/bureau/documents/5/restaurer
    public function restaurer(int $id)
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Réservé au bureau');
        }
        $doc = $this->db->table('documents')->where('id', $id)->get()->getRowArray();
        if (! $doc) {
            return $this->failNotFound('Document introuvable');
        }

        $this->db->table('documents')->where('id', $id)->update(['deleted_at' => null]);
        $this->svc->log($id, $doc['titre'], 'Restauré depuis la corbeille');

        return $this->respond(['ok' => true]);
    }

    // GET /api/bureau/journal
    public function journal()
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Réservé au bureau');
        }
        $rows = $this->db->table('journal_documents j')
            ->select('j.*, u.nom')
            ->join('demo_users u', 'u.id = j.user_id', 'left')
            ->orderBy('j.id', 'DESC')
            ->get(100)->getResultArray();

        return $this->respond(array_map(static fn ($j) => [
            'id'     => (int) $j['id'],
            'date'   => date('d/m/Y H:i', strtotime($j['created_at'])),
            'user'   => $j['nom'],
            'action' => $j['action'],
            'doc'    => $j['doc_titre'],
        ], $rows));
    }
}
