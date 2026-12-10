<?php

namespace App\Libraries\Sondages;

use App\Libraries\Messagerie\DepotMessagerie;

/**
 * Logique des sondages : la façade lui délègue tout, pour garder la façade sans conditions.
 * Enchaîne vérification → enregistrement → diffusion en temps réel.
 */
class ServiceSondages
{
    public function __construct(
        private DepotSondages $depot,
        private DepotMessagerie $messagerie,
        private VerificateurSondages $verificateur,
        private DiffuseurSondages $diffuseur
    ) {
    }

    /** Sondages d'une conversation, vus par un·e adhérent·e (avec sa réponse) */
    public function sondages(int $idConversation, int $idAdherent): array
    {
        $sondages    = $this->depot->sondagesDe($idConversation);
        $ids         = array_map(static fn ($s) => (int) $s['id'], $sondages);
        $options     = $this->depot->options($ids);
        $mesReponses = $this->depot->reponsesDe($idAdherent, $ids);

        return array_map(
            fn ($s) => $this->formater($s, $options) + ['ma_reponse' => isset($mesReponses[$s['id']]) ? (int) $mesReponses[$s['id']] : null],
            $sondages
        );
    }

    /** @return Erreur[] */
    public function creer(int $idAuteur, int $idConversation, string $question, array $options, string $dateFin): array
    {
        $participation = $this->messagerie->participation($idConversation, $idAuteur);
        $libelles      = $this->nettoyer($options);
        $fin           = $this->dateSql($dateFin);
        $erreurs       = $this->verificateur->verifierCreation($participation, trim($question), $libelles, $fin, date('Y-m-d H:i:s'));

        if ($erreurs === []) {
            $id = $this->depot->ajouterSondage($idConversation, $idAuteur, trim($question), $libelles, $fin);
            $this->diffuseur->nouveauSondage($idConversation, $this->sondagePublic($id));
        }

        return $erreurs;
    }

    /** @return Erreur[] */
    public function repondre(int $idAdherent, int $idSondage, int $idOption): array
    {
        $sondage       = $this->depot->sondage($idSondage);
        $participation = $sondage ? $this->messagerie->participation((int) $sondage['conversation_id'], $idAdherent) : null;
        $option        = $this->depot->option($idOption);
        $dejaRepondu   = $this->depot->aRepondu($idSondage, $idAdherent);
        $erreurs       = $this->verificateur->verifierReponse($sondage, $participation, $option, $dejaRepondu, date('Y-m-d H:i:s'));

        if ($erreurs === [] && ! $this->depot->ajouterReponse($idSondage, $idAdherent, $idOption)) {
            $erreurs = [new Erreur(TypeErreur::DEJA_REPONDU, ContexteErreur::REPONSE, 'Vous avez déjà répondu à ce sondage.')];
        }
        if ($erreurs === []) {
            $this->diffuseur->sondageMisAJour((int) $sondage['conversation_id'], $this->sondagePublic($idSondage));
        }

        return $erreurs;
    }

    /** Un sondage sans « ma_reponse » : c'est ce qui est envoyé à tout le monde en temps réel */
    private function sondagePublic(int $idSondage): array
    {
        $sondage = $this->depot->sondage($idSondage);

        return $this->formater($sondage, $this->depot->options([$idSondage]));
    }

    /** Met un sondage au format JSON de l'API (nombres en int, booléens en bool) */
    private function formater(array $sondage, array $toutesOptions): array
    {
        $options = array_values(array_filter($toutesOptions, static fn ($o) => (int) $o['sondage_id'] === (int) $sondage['id']));

        return [
            'id'              => (int) $sondage['id'],
            'conversation_id' => (int) $sondage['conversation_id'],
            'auteur_id'       => (int) $sondage['auteur_id'],
            'auteur'          => $sondage['auteur'],
            'question'        => $sondage['question'],
            'date_fin'        => $sondage['date_fin'],
            'created_at'      => $sondage['created_at'],
            'termine'         => $sondage['date_fin'] <= date('Y-m-d H:i:s'),
            'nb_membres'      => (int) $sondage['nb_membres'],
            'nb_reponses'     => (int) $sondage['nb_reponses'],
            'options'         => array_map(static fn ($o) => [
                'id'          => (int) $o['id'],
                'libelle'     => $o['libelle'],
                'nb_reponses' => (int) $o['nb_reponses'],
            ], $options),
        ];
    }

    /** Enlève les espaces autour des réponses et les lignes vides */
    private function nettoyer(array $options): array
    {
        $libelles = array_map(static fn ($o) => trim((string) $o), $options);

        return array_values(array_filter($libelles, static fn (string $l) => $l !== ''));
    }

    /** '2026-12-11T20:00' → '2026-12-11 20:00:00' ; null si la date est illisible */
    private function dateSql(string $date): ?string
    {
        $d = trim($date) === '' ? false : date_create($date); // date_create('') donnerait « maintenant »

        return $d ? $d->format('Y-m-d H:i:s') : null;
    }
}
