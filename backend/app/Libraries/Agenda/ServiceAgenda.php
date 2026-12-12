<?php

namespace App\Libraries\Agenda;

/**
 * Logique de la partie Agenda : la façade lui délègue tout, pour rester sans conditions.
 * Les vérifications sont dans VerificateurAgenda, le SQL dans DepotAgenda.
 */
class ServiceAgenda
{
    public function __construct(
        private DepotAgenda $depot,
        private VerificateurAgenda $verificateur
    ) {
    }

    // =================================================================
    //  EX-AG-01 : consultation
    // =================================================================

    /**
     * Partie publique : événements publics seulement, sans lien de visio.
     * Partie adhérents : publics, privés et ceux de ses groupes (le bureau voit tous les groupes).
     */
    public function evenements(int $idAdherent, string $debut, string $fin, bool $public): array
    {
        $debut = $this->verificateur->jour($debut, date('Y-m-01'));
        $fin   = $this->verificateur->jour($fin, date('Y-m-t'));

        $evenements = $public
            ? $this->depot->evenements($debut, $fin, ['public'], [], false)
            : $this->depot->evenements($debut, $fin, ['public', 'prive'], $this->depot->groupesDe($idAdherent), $this->depot->estBureau($idAdherent));

        // Le lien de visio n'apparaît jamais dans la partie publique (EX-AG-02)
        return $public
            ? array_map(static fn (array $e) => ['lien_visio' => null] + $e, $evenements)
            : $evenements;
    }

    public function groupes(): array
    {
        return $this->depot->groupes();
    }

    // =================================================================
    //  EX-AG-02 : création, modification, annulation (bureau)
    // =================================================================

    /** @return array{erreurs: Erreur[], id: int|null} */
    public function creer(int $idAuteur, array $champs): array
    {
        $ctx     = ContexteErreur::CREATION;
        $erreurs = $this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), $ctx);
        [$evenement, $erreursChamps] = $erreurs === [] ? $this->preparer($champs, $ctx) : [null, []];
        $erreurs = [...$erreurs, ...$erreursChamps];
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'id' => null];
        }

        $maintenant = date('Y-m-d H:i:s');
        $id         = $this->depot->ajouter($evenement + ['cree_par' => $idAuteur, 'created_at' => $maintenant, 'updated_at' => $maintenant]);

        return $id === null
            ? ['erreurs' => [new Erreur(TypeErreur::ECHEC_ENREGISTREMENT, $ctx, "L'enregistrement a échoué, réessayez.")], 'id' => null]
            : ['erreurs' => [], 'id' => $id];
    }

    public function modifier(int $idAuteur, int $idEvenement, array $champs): array
    {
        $ctx     = ContexteErreur::MODIFICATION;
        $erreurs = [
            ...$this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), $ctx),
            ...$this->verificateur->verifierModifiable($this->depot->evenement($idEvenement), $ctx),
        ];
        if ($erreurs !== []) {
            return $erreurs;
        }
        [$evenement, $erreurs] = $this->preparer($champs, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }

        return $this->resultat($this->depot->modifier($idEvenement, $evenement + ['updated_at' => date('Y-m-d H:i:s')]), $ctx);
    }

    /** L'événement n'est pas supprimé : il reste affiché, barré, jusqu'à sa date (EX-AG-01 / EX-AG-02) */
    public function annuler(int $idAuteur, int $idEvenement): array
    {
        $ctx     = ContexteErreur::ANNULATION;
        $erreurs = [
            ...$this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), $ctx),
            ...$this->verificateur->verifierModifiable($this->depot->evenement($idEvenement), $ctx),
        ];

        return $erreurs !== [] ? $erreurs : $this->resultat($this->depot->annuler($idEvenement, date('Y-m-d H:i:s')), $ctx);
    }

    // =================================================================

    /**
     * Vérifie les champs saisis et prépare la ligne à enregistrer.
     *
     * @param array{titre: string, type: string, couleur: string, debut: string, fin: string, visibilite: string,
     *              groupe_id: int|null, modalite: string, adresse: string, lien_visio: string} $c
     *
     * @return array{0: array|null, 1: Erreur[]}
     */
    private function preparer(array $c, ContexteErreur $ctx): array
    {
        $titre    = trim($c['titre']);
        $adresse  = trim($c['adresse']);
        $lien     = trim($c['lien_visio']);
        $debut    = $this->verificateur->dateHeure($c['debut']);
        $fin      = $this->verificateur->dateHeure($c['fin']);
        $idGroupe = $c['groupe_id'];

        $erreurs = $this->verificateur->verifierEvenement(
            $titre, $c['type'], $c['couleur'], $debut, $fin, $c['visibilite'],
            $idGroupe, $idGroupe !== null && $this->depot->groupeExiste($idGroupe),
            $c['modalite'], $adresse, $lien, $ctx
        );
        if ($erreurs !== []) {
            return [null, $erreurs];
        }

        return [[
            'titre'      => $titre,
            'type'       => $c['type'],
            'couleur'    => $c['couleur'] === '' ? null : $c['couleur'],
            'debut'      => $debut,
            'fin'        => $fin,
            'visibilite' => $c['visibilite'],
            'groupe_id'  => $c['visibilite'] === 'groupe' ? $idGroupe : null,
            'modalite'   => $c['modalite'],
            'adresse'    => $c['modalite'] === 'presentiel' ? $adresse : null,
            'lien_visio' => $c['modalite'] === 'distanciel' ? $lien : null,
        ], []];
    }

    private function resultat(bool $ok, ContexteErreur $ctx): array
    {
        return $ok ? [] : [new Erreur(TypeErreur::ECHEC_ENREGISTREMENT, $ctx, "L'enregistrement a échoué, réessayez.")];
    }
}
