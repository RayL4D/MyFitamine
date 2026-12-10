<?php
namespace App\Controllers\Api;
use App\Controllers\BaseController;
use App\Libraries\PropositionPartagee\DepotProposition;

class PropositionPartagee extends BaseController
{
    public function __construct()
    {
    //...
    }

    //Test 1 : renvoie une proposition en JSON.
    public function lire($numero = 0)
    {
        $model = model(DepotProposition::class);
        $proposition = $model->get_proposition($numero);
        if ($proposition == null)
        {
            return $this->response->setStatusCode(404)->setJSON(['erreur' => 'Introuvable']);
        }
        return $this->response->setJSON($proposition);
    }

    //Test 3 : renvoie le rôle et l'état pour un adhérent (appelé par le serveur Node).
    //ATTENTION : pour le PoC, l'identifiant de l'adhérent est passé dans l'URL, sans authentification.
    public function droits($numero = 0, $adherent_id = 0)
    {
        $model = model(DepotProposition::class);
        $proposition = $model->get_proposition($numero);
        if ($proposition == null)
        {
            return $this->response->setStatusCode(404)->setJSON(['erreur' => 'Introuvable']);
        }
        $role = $model->get_role($proposition->groupe_id, $adherent_id);
        if ($role == null)
        {
            return $this->response->setStatusCode(403)->setJSON(['erreur' => 'Accès refusé']);
        }
        return $this->response->setJSON(['role' => $role, 'etat' => $proposition->etat]);
    }

    //Test 3 : renvoie l'état Yjs enregistré.
    public function yjs($numero = 0)
    {
        $model = model(DepotProposition::class);
        $ligne = $model->get_contenu_yjs($numero);
        return $this->response->setJSON(['yjs' => $ligne ? $ligne->contenu_yjs : null]);
    }

    //Test 3 : enregistre l'état Yjs envoyé par le serveur Node.
    public function sauvegarde($numero = 0)
    {
        $model = model(DepotProposition::class);
        $donnees = $this->request->getJSON(true);
        $model->enregistrer_contenu($numero, $donnees['yjs'], $donnees['texte']);
        return $this->response->setJSON(['ok' => true]);
    }

    public function changer_etat($numero = 0)
    {
        $model = model(DepotProposition::class);
        if ($model->get_proposition($numero) == null)
        {
            return $this->response->setStatusCode(404)->setJSON(['erreur' => 'Introuvable']);
        }
        $donnees = $this->request->getJSON(true);
        $etat = $donnees['etat'] ?? '';
        if ($etat != 'en_edition' && $etat != 'bloquee')
        {
            return $this->response->setStatusCode(400)->setJSON(['erreur' => 'État invalide']);
        }
        $model->changer_etat($numero, $etat);
        return $this->response->setJSON(['etat' => $etat]);
    }
}
