<?php

namespace App\Libraries;

/**
 * Règles du module Documents : droits, masquage, retard, fichiers chiffrés, journal,
 * et mise en forme JSON pour le front React.
 */
class DocumentService
{
    public const IMAGES     = ['jpg', 'jpeg', 'png'];
    public const DELAI      = 7;  // jours pour que le bureau réponde
    public const CORBEILLE  = 30; // jours dans la corbeille

    // Règles de validation du fichier (Upload + Validation de CodeIgniter)
    public const REGLE_FICHIER = 'uploaded[fichier]|max_size[fichier,20480]'
        . '|ext_in[fichier,pdf,doc,docx,odt,jpg,jpeg,png]'
        . '|mime_in[fichier,application/pdf,application/msword,'
        . 'application/vnd.openxmlformats-officedocument.wordprocessingml.document,'
        . 'application/vnd.oasis.opendocument.text,application/zip,image/jpeg,image/png]';

    public const ERREURS_FICHIER = [
        'uploaded' => 'Choisis un fichier',
        'max_size' => 'Fichier trop lourd : 20 Mo maximum',
        'ext_in'   => 'Format refusé : PDF, Word, ODT, JPG ou PNG uniquement',
        'mime_in'  => 'Le contenu du fichier ne correspond pas à son format',
    ];

    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    // ---------- Utilisateurs ----------

    public static function chargerUser(int $id): ?array
    {
        $db = db_connect();
        $u  = $db->table('demo_users')->where('id', $id)->get()->getRowArray();
        if (! $u) {
            return null;
        }
        $membres = $db->table('membres')->where('user_id', $id)->get()->getResultArray();

        return [
            'id'            => (int) $u['id'],
            'nom'           => $u['nom'],
            'role'          => $u['role'],
            'droitImage'    => (bool) $u['droit_image'],
            'mineur'        => (bool) $u['mineur'],
            'groupes'       => array_map('intval', array_column($membres, 'groupe_id')),
            'responsableDe' => array_values(array_map('intval', array_column(
                array_filter($membres, static fn ($m) => (int) $m['est_responsable'] === 1),
                'groupe_id'
            ))),
        ];
    }

    // ---------- Règles ----------

    public function estMasque(int $docId): bool
    {
        return $this->db->table('demandes_suppression')
            ->where('document_id', $docId)
            ->where('motif', 'donnees_personnelles')
            ->where('statut', 'en_attente')
            ->where('date_limite <', date('Y-m-d'))
            ->countAllResults() > 0;
    }

    public function peutVoir(array $user, array $doc): bool
    {
        if ($user['role'] === 'bureau') {
            return true;
        }
        if ($this->estMasque((int) $doc['id'])) {
            return false;
        }
        if ($doc['portee'] === 'club') {
            return true;
        }
        if ($doc['portee'] === 'groupe') {
            return in_array((int) $doc['groupe_id'], $user['groupes'], true);
        }

        return false; // portée bureau
    }

    public function peutGerer(array $user, array $doc): bool
    {
        if ($user['role'] === 'bureau') {
            return true;
        }
        if ($doc['portee'] === 'groupe' && in_array((int) $doc['groupe_id'], $user['responsableDe'], true)) {
            return true;
        }

        return (int) $doc['auteur_id'] === $user['id'];
    }

    public static function estImage(string $nom): bool
    {
        return in_array(strtolower(pathinfo($nom, PATHINFO_EXTENSION)), self::IMAGES, true);
    }

    /** Membres de l'espace concerné qui n'ont pas donné leur droit à l'image */
    public function sansDroitImage(string $portee, ?int $groupe): array
    {
        $b = $this->db->table('demo_users u')->select('u.id, u.nom, u.mineur')->where('u.droit_image', 0);

        if ($portee === 'groupe') {
            $b->join('membres m', 'm.user_id = u.id')->where('m.groupe_id', (int) $groupe);
        } elseif ($portee === 'bureau') {
            $b->where('u.role', 'bureau');
        }

        return array_map(static fn ($p) => [
            'id'     => (int) $p['id'],
            'nom'    => $p['nom'],
            'mineur' => (bool) $p['mineur'],
        ], $b->orderBy('u.nom')->get()->getResultArray());
    }

    // ---------- Fichiers chiffrés (exigence EX-DOC-03) ----------

    public static function dossier(): string
    {
        $dir = WRITEPATH . 'uploads/documents/';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /** Chiffre le contenu et l'enregistre sous un nom aléatoire. Renvoie ce nom. */
    public static function stocker(string $contenu): string
    {
        $nom = bin2hex(random_bytes(16)) . '.enc';
        file_put_contents(self::dossier() . $nom, service('encrypter')->encrypt($contenu));

        return $nom;
    }

    public static function lire(string $nom): string
    {
        return service('encrypter')->decrypt(file_get_contents(self::dossier() . $nom));
    }

    // ---------- Journal ----------

    public function log(?int $docId, string $docTitre, string $action): void
    {
        $this->db->table('journal_documents')->insert([
            'document_id' => $docId,
            'doc_titre'   => $docTitre,
            'user_id'     => CurrentUser::id(),
            'action'      => $action,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    // ---------- Mise en forme JSON (mêmes noms que les fausses données du front) ----------

    public function versions(int $docId): array
    {
        $rows = $this->db->table('document_versions v')
            ->select('v.*, a.nom AS auteur_nom, i.nom AS verif_nom')
            ->join('demo_users a', 'a.id = v.auteur_id', 'left')
            ->join('demo_users i', 'i.id = v.image_verifiee_par', 'left')
            ->where('v.document_id', $docId)
            ->orderBy('v.numero', 'ASC')
            ->get()->getResultArray();

        return array_map(static fn ($v) => [
            'numero'        => (int) $v['numero'],
            'nom'           => $v['nom_original'],
            'date'          => substr($v['created_at'], 0, 10),
            'auteur'        => $v['auteur_nom'],
            'commentaire'   => $v['commentaire'] ?? '',
            'imageVerifiee' => $v['verif_nom'] ? ['par' => $v['verif_nom'], 'date' => substr($v['image_verifiee_le'], 0, 10)] : null,
        ], $rows);
    }

    public function formatDoc(array $d, array $user): array
    {
        return [
            'id'              => (int) $d['id'],
            'titre'           => $d['titre'],
            'portee'          => $d['portee'],
            'groupe'          => $d['groupe_id'] !== null ? (int) $d['groupe_id'] : null,
            'auteurId'        => (int) $d['auteur_id'],
            'officiel'        => (bool) $d['officiel'],
            'typeOfficiel'    => $d['type_officiel'],
            'supprime'        => $d['deleted_at'] !== null,
            'dateSuppression' => $d['deleted_at'] ? substr($d['deleted_at'], 0, 10) : null,
            'masque'          => $this->estMasque((int) $d['id']),
            'peutGerer'       => $this->peutGerer($user, $d),
            'versions'        => $this->versions((int) $d['id']),
        ];
    }

    /** Requête de base pour les demandes, avec le titre du document et le nom du demandeur */
    public function requeteDemandes()
    {
        return $this->db->table('demandes_suppression d')
            ->select('d.*, doc.titre AS doc_titre, u.nom AS demandeur')
            ->join('documents doc', 'doc.id = d.document_id')
            ->join('demo_users u', 'u.id = d.user_id')
            ->orderBy('d.created_at', 'DESC');
    }

    public function formatDemande(array $d): array
    {
        return [
            'id'          => (int) $d['id'],
            'docId'       => (int) $d['document_id'],
            'docTitre'    => $d['doc_titre'],
            'userId'      => (int) $d['user_id'],
            'demandeur'   => $d['demandeur'],
            'motif'       => $d['motif'],
            'explication' => $d['explication'],
            'statut'      => $d['statut'],
            'reponse'     => $d['reponse'] ?? '',
            'date'        => substr($d['created_at'], 0, 10),
            'dateLimite'  => $d['date_limite'],
            'enRetard'    => $d['statut'] === 'en_attente' && $d['date_limite'] < date('Y-m-d'),
        ];
    }

    /** Passe toutes les demandes en cours d'un document au statut donné */
    public function fermerDemandes(int $docId, string $statut, string $reponse): void
    {
        $this->db->table('demandes_suppression')
            ->where('document_id', $docId)
            ->whereIn('statut', ['en_attente', 'corrigee'])
            ->update([
                'statut'      => $statut,
                'reponse'     => $reponse,
                'traitee_par' => CurrentUser::id(),
                'traitee_le'  => date('Y-m-d H:i:s'),
            ]);
    }
}
