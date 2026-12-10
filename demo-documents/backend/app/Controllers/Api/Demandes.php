<?php

namespace App\Controllers\Api;

use App\Libraries\CurrentUser;
use App\Libraries\DocumentService;

class Demandes extends BaseApi
{
    // POST /api/documents/5/demandes (JSON : motif, explication)
    public function create(int $docId)
    {
        $user = CurrentUser::get();
        $doc  = $this->db->table('documents')->where('id', $docId)->where('deleted_at', null)->get()->getRowArray();
        if (! $doc) {
            return $this->failNotFound('Document introuvable');
        }
        if (! $this->svc->peutVoir($user, $doc)) {
            return $this->failForbidden("Vous n'avez pas accès à ce document");
        }

        $d           = $this->donnees();
        $motif       = $d['motif'] ?? '';
        $explication = trim($d['explication'] ?? '');

        if (! in_array($motif, ['erreur', 'obsolete', 'donnees_personnelles', 'image', 'autre'], true)) {
            return $this->erreur('Choisis un motif');
        }
        if (mb_strlen($explication) < 10) {
            return $this->erreur('Explication trop courte (10 caractères minimum)');
        }

        $dejaFaite = $this->db->table('demandes_suppression')
            ->where(['document_id' => $docId, 'user_id' => $user['id'], 'statut' => 'en_attente'])
            ->countAllResults();
        if ($dejaFaite > 0) {
            return $this->erreur('Tu as déjà une demande en attente pour ce document');
        }

        $this->db->table('demandes_suppression')->insert([
            'document_id' => $docId,
            'user_id'     => $user['id'],
            'motif'       => $motif,
            'explication' => $explication,
            'statut'      => 'en_attente',
            'date_limite' => date('Y-m-d', strtotime('+' . DocumentService::DELAI . ' days')),
            'created_at'  => $this->maintenant(),
        ]);
        $this->svc->log($docId, $doc['titre'], 'Demande de suppression');

        return $this->respondCreated(['id' => (int) $this->db->insertID()]);
    }

    // GET /api/mes-demandes
    public function mesDemandes()
    {
        $rows = $this->svc->requeteDemandes()->where('d.user_id', CurrentUser::id())->get()->getResultArray();

        return $this->respond(array_map([$this->svc, 'formatDemande'], $rows));
    }
}
