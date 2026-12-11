<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Données de démo de la messagerie. À lancer après DemoSocle, qui crée les adhérent·es :
 * Julie Lemoine (2, responsable des Seniors), Kevin Simon (3), Hugo Dubois (6), Mamadou Diallo (10).
 */
class DemoMessagerie extends Seeder
{
    public function run()
    {
        $julie = 2;
        $kevin = 3;

        $this->db->table('conversations')->insertBatch([
            ['id' => 1, 'nom' => 'Équipe Seniors', 'type' => 'canal', 'groupe_id' => 1, 'est_annonces' => false],
            ['id' => 2, 'nom' => 'Covoiturage Seniors', 'type' => 'groupe', 'groupe_id' => null, 'est_annonces' => false],
            ['id' => 4, 'nom' => 'Annonces', 'type' => 'canal', 'groupe_id' => null, 'est_annonces' => true],
        ]);

        // Canal Annonces (EX-MSG-01) : tous les adhérent·es le lisent, seul le bureau y écrit
        $adherents = $this->db->table('adherents')->select('id, est_bureau')->where('deleted_at', null)->get()->getResultArray();
        $this->db->table('participations')->insertBatch(array_map(static fn (array $a) => [
            'conversation_id' => 4, 'adherent_id' => (int) $a['id'], 'est_moderateur' => (bool) $a['est_bureau'],
        ], $adherents));

        $this->db->table('participations')->insertBatch([
            // Canal de l'équipe Seniors : Julie modératrice, les autres membres de l'équipe en lecture
            ['conversation_id' => 1, 'adherent_id' => $julie, 'est_moderateur' => true],
            ['conversation_id' => 1, 'adherent_id' => $kevin, 'est_moderateur' => false],
            ['conversation_id' => 1, 'adherent_id' => 6, 'est_moderateur' => false],
            ['conversation_id' => 1, 'adherent_id' => 10, 'est_moderateur' => false],
            // Groupe de discussion : mêmes droits pour tout le monde
            ['conversation_id' => 2, 'adherent_id' => $julie, 'est_moderateur' => false],
            ['conversation_id' => 2, 'adherent_id' => $kevin, 'est_moderateur' => false],
        ]);

        // Messages de démo (dates relatives à maintenant, pour qu'ils paraissent récents)
        $il_y_a = static fn (int $minutes) => date('Y-m-d H:i:s', time() - $minutes * 60);

        $this->db->table('messages')->insertBatch([
            // Canal Équipe Seniors : seule Julie (modératrice) publie
            ['id' => 1, 'conversation_id' => 1, 'auteur_id' => $julie, 'message_cite_id' => null, 'supprime' => false,
             'texte' => 'Convocation pour le match de samedi contre Quimper : rendez-vous au stade à 14 h 15.', 'date_envoi' => $il_y_a(90)],
            ['id' => 2, 'conversation_id' => 1, 'auteur_id' => $julie, 'message_cite_id' => null, 'supprime' => false,
             'texte' => 'Pensez à ramener vos chasubles, merci !', 'date_envoi' => $il_y_a(80)],

            // Groupe Covoiturage Seniors : tout le monde écrit
            ['id' => 3, 'conversation_id' => 2, 'auteur_id' => $kevin, 'message_cite_id' => null, 'supprime' => false,
             'texte' => "Qui peut me prendre samedi pour le match ? J'habite à Saint-Marc.", 'date_envoi' => $il_y_a(60)],
            ['id' => 4, 'conversation_id' => 2, 'auteur_id' => $julie, 'message_cite_id' => 3, 'supprime' => false,
             'texte' => 'Je passe te prendre à 13 h 45 !', 'date_envoi' => $il_y_a(55)],
            ['id' => 5, 'conversation_id' => 2, 'auteur_id' => $kevin, 'message_cite_id' => null, 'supprime' => false,
             'texte' => 'Je peux ramener le gâteau pour après le match.', 'date_envoi' => $il_y_a(50)],
            ['id' => 6, 'conversation_id' => 2, 'auteur_id' => $julie, 'message_cite_id' => 5, 'supprime' => false,
             'texte' => 'Super, merci Kevin !', 'date_envoi' => $il_y_a(45)],

            // Canal Annonces : message du bureau (Marc)
            ['id' => 7, 'conversation_id' => 4, 'auteur_id' => 1, 'message_cite_id' => null, 'supprime' => false,
             'texte' => "Assemblée générale de l'association le samedi 19 décembre à 18 h, salle municipale. Venez nombreux !", 'date_envoi' => $il_y_a(180)],
        ]);

        // Au départ de la démo, tout est lu : les compteurs de non-lus partent de 0
        $this->db->query('UPDATE participations p SET dernier_lu_id = (SELECT MAX(m.id) FROM messages m WHERE m.conversation_id = p.conversation_id)');
    }
}