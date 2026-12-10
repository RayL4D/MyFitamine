<?php

namespace App\Libraries\Vote;

/**
 * Logique de la partie Vote : la façade lui délègue tout, pour rester sans conditions.
 * Les vérifications sont dans VerificateurVote, le SQL dans DepotVote,
 * le calcul du résultat dans CompteurResultat.
 */
class ServiceVotes
{
    public function __construct(
        private DepotVote $depot,
        private VerificateurVote $verificateur,
        private CompteurResultat $compteur
    ) {
    }

    // =================================================================
    //  Consultation
    // =================================================================

    public function parametres(): array
    {
        $p = $this->depot->parametres();

        return [
            'nomAssociation' => $p['nom_association'],
            'quorum'         => ['num' => (int) $p['quorum_num'], 'den' => (int) $p['quorum_den']],
            'majorite'       => ['num' => (int) $p['majorite_num'], 'den' => (int) $p['majorite_den']],
            'ageMinimumVote' => (int) $p['age_minimum_vote'],
        ];
    }

    public function adherentsDemo(): array
    {
        return array_map(static fn (array $a) => [
            'id'            => (int) $a['id'],
            'prenom'        => $a['prenom'],
            'nom'           => $a['nom'],
            'initiales'     => mb_substr($a['prenom'], 0, 1) . mb_substr($a['nom'], 0, 1),
            'age'           => (int) $a['age'],
            'estBureau'     => (bool) $a['est_bureau'],
            'estResponsable' => (int) $a['nb_groupes_responsable'] > 0,
        ], $this->depot->adherentsActifs());
    }

    /**
     * Groupes dont l'adhérent·e est responsable.
     * « propositions » reste vide tant que la partie Propositions n'est pas fusionnée :
     * on y mettra les propositions « bloquées » du groupe, pas encore soumises au vote.
     */
    public function groupesResponsable(int $idAdherent): array
    {
        return array_map(static fn (array $g) => [
            'id'           => (int) $g['id'],
            'nom'          => $g['nom'],
            'propositions' => [],
        ], $this->depot->groupesResponsable($idAdherent));
    }

    /** Colonne « Votants autorisés » de l'écran de création */
    public function apercuVotants(string $portee, ?int $idGroupe, string $dateDebut): array
    {
        $ageMinimum = $this->parametres()['ageMinimumVote'];
        $debut      = $this->dateSql($dateDebut);
        $candidats  = $this->candidatsValides($portee, $idGroupe, $debut);
        $autorises  = $this->assezAges($candidats, $ageMinimum);

        return [
            'autorises'     => count($autorises),
            'moinsDeAgeMin' => count($candidats) - count($autorises),
            'ageMinimum'    => $ageMinimum,
        ];
    }

    /** Votes visibles par l'adhérent·e, au format attendu par le front */
    public function lister(int $idAdherent): array
    {
        return array_map(fn (array $ligne) => $this->versTableau($ligne), $this->depot->votesVisibles($idAdherent));
    }

    // =================================================================
    //  Actions
    // =================================================================

    /** @return Erreur[] */
    public function voter(int $idAdherent, int $idVote, string $choix): array
    {
        $maintenant = $this->maintenant();
        $vote       = $this->depot->vote($idVote);
        $age        = $vote === null ? null : $this->depot->ageA($idAdherent, $vote['date_debut']);
        $votant     = $this->depot->votant($idVote, $idAdherent);
        $choix      = strtolower(trim($choix));

        $erreurs = $this->verificateur->verifierVote($vote, $age, $votant, $choix, $maintenant, $this->parametres()['ageMinimumVote']);
        if ($erreurs !== []) {
            return $erreurs;
        }

        // Deux requêtes simultanées : la seconde ne trouve plus a_vote = 0
        return $this->depot->enregistrerBulletin($idVote, $idAdherent, $choix, $maintenant)
            ? []
            : [new Erreur(TypeErreur::DEJA_VOTE, ContexteErreur::VOTE, 'Vous avez déjà voté.')];
    }

    /**
     * @return Erreur[]
     *
     * Les règles en vigueur et la liste des votants sont figées à la création.
     * Vote de groupe : intitulé libre pour l'instant ; il sera relié à une proposition
     * « bloquée » quand la partie Propositions sera fusionnée.
     */
    public function creer(int $idCreateur, string $portee, ?int $idGroupe, string $titre, string $description, string $dateDebut, string $dateFin): array
    {
        $maintenant     = $this->maintenant();
        $portee         = strtolower(trim($portee));
        $titre          = trim($titre);
        $debut          = $this->dateSql($dateDebut);
        $fin            = $this->dateSql($dateFin);
        $regles         = $this->parametres();
        $estResponsable = $portee === 'groupe' && $idGroupe !== null && $this->depot->estResponsable($idGroupe, $idCreateur);
        $votants        = $this->assezAges($this->candidatsValides($portee, $idGroupe, $debut), $regles['ageMinimumVote']);

        $erreurs = $this->verificateur->verifierCreation(
            $this->depot->adherent($idCreateur),
            $portee,
            $estResponsable,
            $titre,
            $debut,
            $fin,
            $maintenant,
            count($votants)
        );
        if ($erreurs !== []) {
            return $erreurs;
        }

        $idVote = $this->depot->ajouterVote([
            'titre'          => $titre,
            'description'    => trim($description) === '' ? null : trim($description),
            'portee'         => $portee,
            'proposition_id' => null,
            'groupe_id'      => $portee === 'groupe' ? $idGroupe : null,
            'cree_par'       => $idCreateur,
            'date_debut'     => $debut,
            'date_fin'       => $fin,
            'quorum_num'     => $regles['quorum']['num'],
            'quorum_den'     => $regles['quorum']['den'],
            'majorite_num'   => $regles['majorite']['num'],
            'majorite_den'   => $regles['majorite']['den'],
            'etat'           => $debut <= $maintenant ? 'ouvert' : 'a_venir',
            'created_at'     => $maintenant,
            'updated_at'     => $maintenant,
        ], $votants);

        return $idVote === null
            ? [new Erreur(TypeErreur::ECHEC_ENREGISTREMENT, ContexteErreur::CREATION, "Le vote n'a pas pu être créé.")]
            : [];
    }

    /**
     * @return Erreur[]
     *
     * Les votes déjà créés gardent leurs règles (recopiées dans la table votes).
     */
    public function modifierParametres(int $idAdherent, int $quorumNum, int $quorumDen, int $majoriteNum, int $majoriteDen): array
    {
        $erreurs = $this->verificateur->verifierParametres($this->depot->adherent($idAdherent), $quorumNum, $quorumDen, $majoriteNum, $majoriteDen);
        if ($erreurs === []) {
            $this->depot->modifierParametres($quorumNum, $quorumDen, $majoriteNum, $majoriteDen, $this->maintenant());
        }

        return $erreurs;
    }

    // =================================================================
    //  Horloge système (EX-VOT-03)
    // =================================================================

    /**
     * - « à venir » → « ouvert » quand la date de début est atteinte ;
     * - « ouvert » → « validé » ou « rejeté » quand la date de fin est passée.
     */
    public function mettreAJourEtats(): array
    {
        $maintenant = $this->maintenant();

        $aOuvrir = $this->depot->votesAOuvrir($maintenant);
        $this->depot->ouvrir(array_map('intval', array_column($aOuvrir, 'id')), $maintenant);

        $clotures = [];
        foreach ($this->depot->votesACloturer($maintenant) as $vote) {
            $c        = $this->depot->comptes((int) $vote['id']);
            $resultat = $this->compteur->calculer($c['autorises'], $c['participants'], $c['pour'], $c['contre'], $vote);
            if ($this->depot->cloturer((int) $vote['id'], $resultat['etat'], $maintenant)) {
                $clotures[] = ['id' => (int) $vote['id'], 'titre' => $vote['titre']] + $resultat;
            }
        }

        return [
            'ouverts'  => array_map(static fn (array $v) => ['id' => (int) $v['id'], 'titre' => $v['titre']], $aOuvrir),
            'clotures' => $clotures,
        ];
    }

    // =================================================================
    //  Méthodes internes
    // =================================================================

    /** Candidats seulement si la portée, le groupe et la date sont utilisables */
    private function candidatsValides(string $portee, ?int $idGroupe, ?string $debut): array
    {
        $porteeValide = $portee === 'association' || ($portee === 'groupe' && $idGroupe !== null);

        return $porteeValide && $debut !== null ? $this->depot->candidats($portee, $idGroupe, $debut) : [];
    }

    /** @return int[] identifiants des candidats assez âgés */
    private function assezAges(array $candidats, int $ageMinimum): array
    {
        $assezAges = array_filter($candidats, static fn (array $c) => (int) $c['age'] >= $ageMinimum);

        return array_values(array_map(static fn (array $c) => (int) $c['id'], $assezAges));
    }

    /** Convertit une ligne SQL au format attendu par le front */
    private function versTableau(array $l): array
    {
        $initialeNom = mb_substr($l['createur_nom'], 0, 1) . '.';
        $creePar     = $l['portee'] === 'association'
            ? "Créé par le bureau · {$l['createur_prenom']} {$initialeNom}"
            : "Créé par {$l['createur_prenom']} {$initialeNom}, responsable";

        // Résultat visible uniquement après la clôture
        $estClos  = in_array($l['etat'], ['valide', 'rejete'], true);
        $r        = $this->compteur->calculer((int) $l['nb_autorises'], (int) $l['nb_participants'], (int) $l['nb_pour'], (int) $l['nb_contre'], $l);
        $resultat = $estClos ? [
            'pour'             => $r['pour'],
            'contre'           => $r['contre'],
            'quorumAtteint'    => $r['quorumAtteint'],
            'majoriteAtteinte' => $r['majoriteAtteinte'],
        ] : null;

        return [
            'id'                 => (int) $l['id'],
            'titre'              => $l['titre'],
            'description'        => $l['description'] ?? '',
            'portee'             => $l['portee'],
            'groupeNom'          => $l['groupe_nom'],
            'creePar'            => $creePar,
            'dateDebut'          => $this->iso($l['date_debut']),
            'dateFin'            => $this->iso($l['date_fin']),
            'quorum'             => ['num' => (int) $l['quorum_num'], 'den' => (int) $l['quorum_den']],
            'majorite'           => ['num' => (int) $l['majorite_num'], 'den' => (int) $l['majorite_den']],
            'etat'               => $l['etat'],
            'nbVotantsAutorises' => (int) $l['nb_autorises'],
            'nbParticipants'     => (int) $l['nb_participants'],
            // La liste des votants est figée à la création en tenant compte de l'âge :
            // être dans la liste suffit pour avoir le droit de voter.
            'peutVoter'          => $l['moi_autorise'] !== null,
            'aVote'              => (bool) ($l['moi_a_vote'] ?? false),
            'dateMonVote'        => $l['moi_date_vote'] !== null ? $this->iso($l['moi_date_vote']) : null,
            'resultat'           => $resultat,
        ];
    }

    private function maintenant(): string
    {
        return date('Y-m-d H:i:s');
    }

    /** « 2026-12-14T08:00 » → « 2026-12-14 08:00:00 » ; null si vide ou illisible */
    private function dateSql(string $valeur): ?string
    {
        $date = trim($valeur) === '' ? false : date_create($valeur);

        return $date === false ? null : $date->format('Y-m-d H:i:s');
    }

    /** « 2026-12-07 08:00:00 » → « 2026-12-07T08:00:00 » (lisible par JavaScript) */
    private function iso(string $dateSql): string
    {
        return str_replace(' ', 'T', $dateSql);
    }
}
