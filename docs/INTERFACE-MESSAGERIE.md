# Interface de la Messagerie – MyFitamine

> Responsable : Rayan LADRAIT · Version 0.1 · 10/12/2026
> Ce document décrit ce que la partie Messagerie expose, pour qu'une autre partie (par exemple les **sondages dans les discussions**) puisse s'y brancher sans modifier le code existant.

---

## 1. Vue d'ensemble

| Couche | Techno | Emplacement |
|---|---|---|
| Base de données | MySQL (migrations CodeIgniter) | `backend/app/Database/Migrations/2026-12-10-084803_CreerMessagerie.php` |
| Logique métier | CodeIgniter 4 (PHP 8.2) | `backend/app/Libraries/Messagerie/` |
| API REST | Contrôleur CodeIgniter | `backend/app/Controllers/Api/Messagerie.php` + `app/Config/Routes.php` |
| Temps réel | Pusher Channels (`pusher/pusher-php-server` 7.3, `pusher-js` 8.6) | `DiffuseurPusher.php` (serveur), `frontend/src/messagerie/pusher.js` (client) |
| Interface | React 19 + Vite (PWA) | `frontend/src/messagerie/` (onglet déclaré dans `frontend/src/parties.js`) |

Trajet d'un message :

```
React (POST /api/...) → Contrôleur → Façade GestionMessagerie → ServiceMessages
   → VerificateurMessagerie (droits) → DepotMessagerie (MySQL)
   → DiffuseurPusher.trigger("conversation-{id}", événement) → Pusher → navigateurs abonnés
```

---

## 2. Modèle de données

```
adherents      socle commun (voir docs/BASE-DE-DONNEES.md)
conversations  (id, nom, type ENUM('canal','groupe'))
participations (conversation_id, adherent_id)  PK composée
               est_moderateur BOOLEAN, notifications_actives BOOLEAN
messages       (id, conversation_id, auteur_id, texte TEXT,
                message_cite_id NULL, supprime BOOLEAN, date_envoi DATETIME)
```

- Clés étrangères en `CASCADE` vers `conversations` et `adherents`.
- Un message supprimé n'est **pas** effacé : `supprime = 1`, et l'API renvoie le texte « Message supprimé ».
- La table `adherents` vient du **socle commun** (migration `CreerSocle`) : la messagerie ne la crée pas. Voir [BASE-DE-DONNEES.md](BASE-DE-DONNEES.md).

Données de démo (seeder `DemoMessagerie`, à lancer après `DemoSocle`) :

| id | Adhérent·e | Rôle |
|---|---|---|
| 2 | Julie Lemoine | Modératrice du canal 1, membre du groupe 2 |
| 3 | Kevin Simon | Membre du canal 1 (lecture seule), membre du groupe 2 |
| 6, 10 | Hugo Dubois, Mamadou Diallo | Membres du canal 1 (lecture seule) |

| id | Conversation | Type |
|---|---|---|
| 1 | Équipe Seniors | canal |
| 2 | Covoiturage Seniors | groupe |

Réinitialiser : `php spark migrate:refresh --all`, puis `php spark db:seed DemoSocle` et `php spark db:seed DemoMessagerie`.

---

## 3. Règles métier (droits)

| Action | Groupe de discussion | Canal |
|---|---|---|
| Créer | Tout·e adhérent·e (nom de 1 à 100 caractères, au moins une autre personne ; le ou la créateur·rice en fait partie) | Membre du bureau : il choisit les membres et au moins un·e modérateur·rice. Le canal par défaut d'un groupe du club garde son `groupe_id`. Le canal « Annonces » (`est_annonces`) réunit tout le monde, seul le bureau y écrit |
| Membres | Tout membre ajoute ou retire quelqu'un | Un·e modérateur·rice nomme d'autres modérateur·rices (dans Annonces : uniquement des membres du bureau) |
| Quitter | Tout le monde, à tout moment | Tout le monde, à tout moment |
| Lire | Membre | Membre |
| Publier | Tout membre | Modérateur·rice uniquement |
| Supprimer un message | Son auteur·rice | Son auteur·rice ou un·e modérateur·rice |
| Citer (répondre à) un message | Message de la même conversation | Idem |

Ces règles sont vérifiées par `VerificateurMessagerie`. Un sondage devrait suivre la même logique (qui peut créer, qui peut voter).

---

## 4. Façade PHP : `GestionMessagerie`

Namespace : `App\Libraries\Messagerie`. Seul point d'entrée du module (conventions du cours : paramètres = identifiants, pas de `for`/`if` dans la façade, erreurs renvoyées en liste, pas d'exception).

```php
$messagerie = new GestionMessagerie();

$messagerie->getConversations(int $idAdherent): array
$messagerie->getMessages(int $idConversation): array

/** @return Erreur[]  liste vide = succès */
$messagerie->publierMessage(int $idAuteur, int $idConversation, string $texte, ?int $idMessageCite): array

/** @return Erreur[]  liste vide = succès */
$messagerie->supprimerMessage(int $idDemandeur, int $idMessage): array
```

### Classes internes (utiles pour réutiliser la logique)

| Classe | Rôle | Méthodes utiles |
|---|---|---|
| `DepotMessagerie` | Toutes les requêtes SQL | `conversationsDe()`, `messages()`, `participation($idConv, $idAdh)` (renvoie la ligne + `type`, ou `null` si non membre), `message()`, `messageAffiche()`, `ajouterMessage()`, `marquerSupprime()` |
| `ServiceMessages` | Enchaîne vérification → enregistrement → diffusion | `publier()`, `supprimer()` |
| `VerificateurMessagerie` | Contrôle des droits | `verifierPublication()`, `verifierSuppression()` |
| `DiffuseurPusher` | Envoi temps réel | `messagePublie($idConv, $message)`, `messageSupprime($idConv, $idMessage)` |
| `Erreur` | Une erreur (JSON : `type`, `contexte`, `detail`) | – |
| `TypeErreur` (enum) | `PAS_MEMBRE`, `PAS_MODERATEUR`, `PAS_AUTEUR`, `MESSAGE_VIDE`, `MESSAGE_INCONNU`, `MESSAGE_CITE_INCONNU` | – |
| `ContexteErreur` (enum) | `PUBLICATION`, `SUPPRESSION` | – |

Exemple : savoir si un·e adhérent·e est membre / modérateur·rice d'une conversation :

```php
$p = (new DepotMessagerie())->participation($idConversation, $idAdherent);
// null → pas membre
// $p['type'] === 'canal' && $p['est_moderateur'] → modérateur·rice du canal
```

---

## 5. API REST

Base : `http://localhost:8080/api` (côté React, appeler simplement `/api/...` : le proxy Vite redirige).

| Méthode | Route | Corps JSON | Réponse |
|---|---|---|---|
| GET | `/adherents/{id}/conversations` | – | Liste des conversations |
| GET | `/conversations/{id}/messages` | – | Liste des messages |
| POST | `/conversations/{id}/messages` | `{ "auteur_id": 1, "texte": "...", "message_cite_id": null }` | `200 { ok: true, erreurs: [] }` ou `403 { ok: false, erreurs: [...] }` |
| POST | `/messages/{id}/supprimer` | `{ "demandeur_id": 1 }` | Idem |
| GET | `/push/cle-publique` | – | `{ "cle": "<clé VAPID publique>" }` |
| POST | `/adherents/{id}/abonnements-push` | Abonnement du navigateur (`{ endpoint, keys: { p256dh, auth } }`) | Idem |
| GET | `/messagerie/adherents` | – | Adhérent·es que l'on peut ajouter à un groupe (`id`, `prenom`, `nom`) |
| POST | `/conversations` | `{ "createur_id": 3, "nom": "Sortie bowling", "membres": [2, 6] }` | `200 { ok: true, erreurs: [], id: 3 }` ou `403` (`NOM_INVALIDE`, `MEMBRES_MANQUANTS`, `ADHERENT_INCONNU`) ; chaque membre reçoit l'événement Pusher `nouvelle-conversation` sur la chaîne `adherent-{id}` |
| GET | `/messagerie/groupes` | – | Groupes du club et leurs membres (pour pré-remplir un canal) |
| POST | `/canaux` | `{ "createur_id": 1, "nom": "Équipe U15", "membres": [1, 7, 8], "moderateurs": [1], "groupe_id": 2 }` | `200 { ok, erreurs, id }` ou `403` (`PAS_BUREAU`, `NOM_INVALIDE`, `MEMBRES_MANQUANTS`, `MODERATEUR_MANQUANT`, `GROUPE_INCONNU`, `ADHERENT_INCONNU`) |
| GET | `/conversations/{id}/membres` | – | Membres (`id`, `prenom`, `nom`, `est_bureau`, `est_moderateur`) |
| POST | `/conversations/{id}/membres` | `{ "demandeur_id": 3, "adherent_id": 6 }` | Groupe uniquement (`RESERVE_AUX_GROUPES`, `PAS_MEMBRE`, `DEJA_MEMBRE`) |
| POST | `/conversations/{id}/membres/{adherent}/retirer` | `{ "demandeur_id": 3 }` | Groupe uniquement (`CIBLE_PAS_MEMBRE`…) |
| POST | `/conversations/{id}/moderateurs` | `{ "demandeur_id": 2, "adherent_id": 3 }` | Canal uniquement (`PAS_MODERATEUR`, `DEJA_MODERATEUR`, `PAS_BUREAU` dans Annonces) |
| POST | `/conversations/{id}/quitter` | `{ "adherent_id": 3 }` | Idem (`PAS_MEMBRE`) |
| POST | `/conversations/{id}/lu` | `{ "adherent_id": 3 }` | Idem (la conversation est lue : `non_lus` repasse à 0) |
| POST | `/conversations/{id}/notifications` | `{ "adherent_id": 3, "actives": false }` | Idem (couper / réactiver pour cet·te adhérent·e) |

### Format d'une conversation

```json
{
  "id": "1", "nom": "Équipe Seniors", "type": "canal",
  "est_moderateur": "1", "notifications_actives": "1",
  "nb_membres": "4", "nb_moderateurs": "1",
  "dernier_id": "2", "dernier_auteur_id": "2", "dernier_auteur": "Julie Lemoine",
  "dernier_texte": "Pensez à ramener vos chasubles, merci !", "dernier_date": "2026-12-10 19:39:02"
}
```

Les conversations sont triées de la plus récente à la plus ancienne (date du dernier message).

### Format d'un message

```json
{
  "id": "4",
  "auteur_id": "1",
  "auteur": "Julie Lemoine",
  "texte": "Je passe te prendre à 13 h 45 !",
  "supprime": "0",
  "date_envoi": "2026-12-10 10:42:00",
  "message_cite_id": "3",
  "texte_cite": "Qui peut me prendre samedi… ?",
  "auteur_cite": "Kevin Simon",
  "auteur_moderateur": "1"
}
```

> ⚠️ MySQL renvoie les nombres et booléens sous forme de **chaînes** : côté React, convertir avec `Number(...)` avant de comparer.

### Format d'une erreur

```json
{ "type": "PAS_MODERATEUR", "contexte": "PUBLICATION", "detail": "Seul·es les modérateur·rices du canal peuvent publier." }
```

Une collection Postman est disponible : `backend/postman/MyFitamine-Messagerie.postman_collection.json`.

---

## 6. Temps réel (Pusher)

- **Une chaîne par conversation** : `conversation-{id}`.
- Événements actuellement envoyés par le serveur :

| Événement | Données | Quand |
|---|---|---|
| `nouveau-message` | Un message complet (format ci-dessus) | Après une publication réussie |
| `message-supprime` | `{ "id": 4 }` | Après une suppression réussie |

- Côté serveur, publier un événement : `$pusher->trigger('conversation-' . $idConv, 'nom-evenement', $donnees)` (voir `DiffuseurPusher`).
- Côté client, écouter : `pusher.subscribe('conversation-' + id).bind('nom-evenement', callback)` (voir `Conversation` dans `messagerie/Conversation.jsx`). Ne pas appeler `pusher.unsubscribe` dans une partie : la liste des conversations est déjà abonnée ; retirer seulement ses propres écouteurs avec `unbind(evenement, callback)`.
- La clé **secrète** reste dans `backend/.env` ; le frontend n'utilise que la clé publique (`frontend/.env.local` : `VITE_PUSHER_KEY`, `VITE_PUSHER_CLUSTER`).

---

## 7. Frontend

### `src/messagerie/api.js`

```js
getConversations(idAdherent)              // GET
getMessages(idConversation)               // GET
publierMessage(idConversation, corps)     // POST → { ok, erreurs }
supprimerMessage(idMessage, idDemandeur)  // POST → { ok, erreurs }
```

Les fonctions internes `lire(url)` et `poster(url, corps)` peuvent être réutilisées pour de nouvelles routes.

### `src/messagerie/pusher.js`

Exporte une instance unique `pusher` (à réutiliser, ne pas en créer une seconde).

### Composants

| Fichier | Composant | Rôle |
|---|---|---|
| `messagerie/Messagerie.jsx` | `PartieMessagerie` (export par défaut) | Choix du compte de démo (`moi = { id, nom, role }`), puis affichage de la messagerie |
| | `ChoixAdherent` | Écran qui remplace la connexion pour la démo |
| | `Messagerie` | Compte connecté, liste des canaux / groupes ; met à jour l'aperçu du dernier message en temps réel |
| | `ListeConversations` | Une liste (Canaux ou Groupes de discussion) |
| `messagerie/Conversation.jsx` | `Conversation` (export par défaut) | Fil de messages, abonnement Pusher, envoi, réponse, suppression |
| | `FeuilleActions` | Mobile : actions d'un message (répondre, copier, supprimer) dans un panneau en bas de l'écran |
| | `ConfirmationSuppression` | Ordinateur : fenêtre de confirmation avant suppression |
| `messagerie/outils.js` | – | Mise en forme : `nomCourt`, `initiales`, `dateCourte`, `libelleJour`, `copierTexte`, `ecranTactile` |

Icônes : librairie **lucide-react** (`import { Reply } from 'lucide-react'`).
Sur ordinateur, les actions d'un message apparaissent au survol ; sur écran tactile (`@media (hover: none)`), on touche le message pour ouvrir ses actions.

Props de `Conversation` : `conv` (objet conversation), `moi` (adhérent·e connecté·e), `onRetour`.
Variables utiles dans `Conversation` : `idConv`, `moderateur`, `peutEcrire`, `messages`, `setErreurs`.

Styles : `src/messagerie/Messagerie.css` (version mobile ≤ 700 px). Les couleurs de la charte viennent de `src/App.css`.

### Notifications push

- Librairie serveur : `minishlink/web-push` (^11, MIT ; la v10 exige Guzzle 7 alors que Pusher utilise Guzzle 8), clés VAPID dans `backend/.env` (`php spark push:cles` les génère).
- Table `abonnements_push` (un navigateur = un abonnement, rattaché à l'adhérent·e connecté·e).
- `NotificateurPush` envoie, après chaque publication ou suppression, un push aux membres de la conversation (sauf l'auteur·e et ceux qui ont coupé les notifications). Le contenu des messages n'est jamais envoyé.
- `src/sw.js` (service worker) : une notification par conversation (« Équipe Seniors : 3 nouveaux messages »), le compteur baisse ou la notification disparaît si les messages sont supprimés.
- `src/messagerie/notifications.js` : demande de permission et abonnement. Les notifications exigent https (tunnel Cloudflare) ; sur iPhone, l'appli doit être installée sur l'écran d'accueil.

---

## 8. Points d'extension pour les sondages

Ce sont des **suggestions** pour se brancher sans casser la messagerie ; le choix final revient à la personne responsable des sondages.

1. **Bouton « + » de la zone de saisie** (`messagerie/Conversation.jsx`, classe `bouton-plus`) : il existe déjà mais ne fait rien. C'est l'emplacement prévu pour ouvrir un menu « Créer un sondage ».
2. **Droits** : réutiliser `DepotMessagerie::participation()` pour savoir si l'adhérent·e est membre (voter) et s'il / elle peut publier dans la conversation (créer : même règle que publier).
3. **Base de données** : créer vos propres tables dans **une nouvelle migration** (ne pas modifier `CreerMessagerie`), reliées à `conversations.id` et `adherents.id`.
4. **API** : ajouter vos routes dans le groupe `api` de `Routes.php`, avec un contrôleur et une façade à vous (ex. `GestionSondages`), en suivant les mêmes conventions (identifiants en paramètres, liste d'`Erreur` en retour, code 200 / 403).
5. **Temps réel** : publier vos propres événements **sur la même chaîne** `conversation-{id}` (ex. `nouveau-sondage`, `vote-enregistre`) et les écouter dans le `useEffect` de `Conversation`, à côté de `nouveau-message`.
6. **Affichage dans le fil** : si un sondage doit apparaître parmi les messages, prévoir un champ qui permet de les distinguer et de les trier ensemble par date. À discuter ensemble avant de modifier la table `messages`.

Ce qu'il ne faut **pas** changer sans me prévenir : le nom des chaînes Pusher, le format JSON des messages, les routes existantes et la signature de la façade.

---

## 9. Lancer le projet en local

```bash
# Backend (WAMP / MySQL démarré, base "myfitamine")
cd backend
php spark migrate --all
php spark db:seed DemoSocle
php spark db:seed DemoMessagerie
php spark serve            # http://localhost:8080

# Frontend
cd frontend
npm install
npm run dev                # http://localhost:5173
```

Fichiers d'environnement à créer soi-même (non versionnés) :
- `backend/.env` : connexion MySQL + `PUSHER_APP_ID`, `PUSHER_KEY`, `PUSHER_SECRET`, `PUSHER_CLUSTER`
- `frontend/.env.local` : `VITE_PUSHER_KEY`, `VITE_PUSHER_CLUSTER`

Les identifiants Pusher sont à demander à Rayan (ne pas les publier sur Git).

### Créer le canal d'un nouveau groupe depuis une autre partie (EX-MSG-01)

La partie qui crée un groupe ou une équipe du club peut créer son canal par défaut en une ligne :

```php
(new \App\Libraries\Messagerie\GestionMessagerie())->creerCanal($idMembreDuBureau, 'Équipe U13', $idsMembres, $idsModerateurs, $idGroupe);
```

Le socle commun n'a pas de rôle « administrateur » : en attendant, c'est le bureau qui en a les droits.
