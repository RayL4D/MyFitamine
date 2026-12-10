<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Données de démo des sondages. À lancer après DemoSocle et DemoMessagerie.
 * Relançable : remet les sondages et le canal « Équipe U15 » à zéro.
 *
 * Ajoute le canal « Équipe U15 » (conversation 3) : Marc (1) modérateur,
 * Léa (7, 14 ans) et Nathan (8, 15 ans) membres, pour montrer que les moins
 * de 16 ans peuvent répondre à un sondage.
 */
class DemoSondages extends Seeder
{
    public function run()
    {
        $marc = 1;
        $julie = 2;
        $kevin = 3;
        $hugo = 6;
        $lea = 7;
        $mamadou = 10;

        // Remise à zéro (la suppression de la conversation 3 supprime aussi ses participations et messages)
        $this->db->disableForeignKeyChecks();
        $this->db->table('sondage_reponses')->truncate();
        $this->db->table('sondage_options')->truncate();
        $this->db->table('sondages')->truncate();
        $this->db->enableForeignKeyChecks();
        $this->db->table('conversations')->where('id', 3)->delete();

        // Canal de l'équipe U15
        $this->db->table('conversations')->insert(['id' => 3, 'nom' => 'Équipe U15', 'type' => 'canal']);
        $this->db->table('participations')->insertBatch([
            ['conversation_id' => 3, 'adherent_id' => $marc, 'est_moderateur' => true],
            ['conversation_id' => 3, 'adherent_id' => $lea, 'est_moderateur' => false],
            ['conversation_id' => 3, 'adherent_id' => 8, 'est_moderateur' => false],
        ]);

        // Dates relatives à maintenant
        $il_y_a = static fn (int $minutes) => date('Y-m-d H:i:s', time() - $minutes * 60);
        $dans = static fn (string $delai) => date('Y-m-d H:i:s', strtotime($delai));

        $this->db->table('messages')->insert([
            'conversation_id' => 3, 'auteur_id' => $marc, 'message_cite_id' => null, 'supprime' => false,
            'texte' => "Avec le tournoi qui approche, je propose un entraînement en plus cette semaine.",
            'date_envoi' => $il_y_a(20),
        ]);

        // 1. Canal U15 : sondage ouvert, Léa a répondu, Nathan pas encore
        // 2. Groupe Covoiturage Seniors : sondage ouvert, Julie a répondu, Kevin pas encore
        // 3. Canal Équipe Seniors : sondage terminé hier
        $this->db->table('sondages')->insertBatch([
            ['id' => 1, 'conversation_id' => 3, 'auteur_id' => $marc,
             'question' => "Quel jour pour l'entraînement supplémentaire ?",
             'date_fin' => $dans('tomorrow 20:00'), 'created_at' => $il_y_a(15)],
            ['id' => 2, 'conversation_id' => 2, 'auteur_id' => $kevin,
             'question' => "Qui vient au repas d'après-match samedi ?",
             'date_fin' => $dans('+2 days 12:00'), 'created_at' => $il_y_a(40)],
            ['id' => 3, 'conversation_id' => 1, 'auteur_id' => $julie,
             'question' => 'Quelle couleur pour le maillot extérieur ?',
             'date_fin' => $dans('yesterday 20:00'), 'created_at' => $il_y_a(3 * 24 * 60)],
        ]);

        $this->db->table('sondage_options')->insertBatch([
            ['id' => 1, 'sondage_id' => 1, 'position' => 1, 'libelle' => 'Mercredi 16 déc. · 17 h 30'],
            ['id' => 2, 'sondage_id' => 1, 'position' => 2, 'libelle' => 'Samedi 19 déc. · 10 h 00'],
            ['id' => 3, 'sondage_id' => 1, 'position' => 3, 'libelle' => 'Je ne peux pas'],
            ['id' => 4, 'sondage_id' => 2, 'position' => 1, 'libelle' => 'Oui'],
            ['id' => 5, 'sondage_id' => 2, 'position' => 2, 'libelle' => 'Non'],
            ['id' => 6, 'sondage_id' => 2, 'position' => 3, 'libelle' => 'Peut-être'],
            ['id' => 7, 'sondage_id' => 3, 'position' => 1, 'libelle' => 'Bleu marine'],
            ['id' => 8, 'sondage_id' => 3, 'position' => 2, 'libelle' => 'Blanc'],
        ]);

        $this->db->table('sondage_reponses')->insertBatch([
            ['sondage_id' => 1, 'adherent_id' => $lea, 'sondage_option_id' => 1, 'created_at' => $il_y_a(10)],
            ['sondage_id' => 2, 'adherent_id' => $julie, 'sondage_option_id' => 4, 'created_at' => $il_y_a(30)],
            ['sondage_id' => 3, 'adherent_id' => $kevin, 'sondage_option_id' => 7, 'created_at' => $il_y_a(2 * 24 * 60)],
            ['sondage_id' => 3, 'adherent_id' => $hugo, 'sondage_option_id' => 7, 'created_at' => $il_y_a(2 * 24 * 60)],
            ['sondage_id' => 3, 'adherent_id' => $mamadou, 'sondage_option_id' => 8, 'created_at' => $il_y_a(2 * 24 * 60)],
        ]);
    }
}
