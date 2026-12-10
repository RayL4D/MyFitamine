# Interface des Sondages – MyFitamine

> Responsable : François SINER · Version 0.1 · 10/12/2026
> Les sondages vivent **dans la messagerie** (partie de Rayan LADRAIT, voir [INTERFACE-MESSAGERIE.md](INTERFACE-MESSAGERIE.md)).
> Ce document décrit ce qu'ils ajoutent, pour pouvoir s'y brancher ou les faire évoluer sans casser la messagerie.

---

## 1. Vue d'ensemble

Un sondage est **consultatif** :

- il est publié dans une conversation (canal ou groupe de discussion) et s'affiche dans le fil, au milieu des messages ;
- il est **ouvert à tous les membres de la conversation, y compris les moins de 16 ans** ;
- il ne valide **aucune** proposition (c'est le rôle des votes, voir `INTERFACE-VOTE.md`).

| Couche | Techno | Emplacement |
|---|---|---|
| Base de données | MySQL (migration CodeIgniter) | `backend/app/Database/Migrations/2026-12-10-210500_CreerSondages.php` |
| Logique métier | CodeIgniter 4 (PHP 8.2) | `backend/app/Libraries/Sondages/` |
| API REST | Contrôleur CodeIgniter | `backend/app/Controllers/Api/Sondages.php` + bloc `// Sondages` de `app/Config/Routes.php` |
| Temps réel | Pusher (même chaîne que la messagerie) | `DiffuseurSondages` côté serveur, `useSondages.js` côté React |
| Interface | React 19 + Vite, CSS simple | `frontend/src/sondages/`, branché dans `messagerie/Messagerie.jsx` |

Trajet d'une réponse :

```
React (POST /api/sondages/{id}/reponses) → Contrôleur Sondages → Façade GestionSondages → ServiceSondages
   → VerificateurSondages (règles) → DepotSondages (MySQL) → DiffuseurSondages (Pusher « sondage-mis-a-jour »)
```

---

## 2. Modèle de données

```mermaid
erDiagram
    conversations ||--o{ sondages : "contient"
    adherents ||--o{ sondages : "auteur_id"
    sondages ||--|{ sondage_options : "2 à 5"
    sondages ||--o{ sondage_reponses : ""
    sondage_options ||--o{ sondage_reponses : ""
    adherents ||--o{ sondage_reponses : ""
```

```
sondages          (id, conversation_id → conversations, auteur_id → adherents,
                   question VARCHAR(255), date_fin, created_at, updated_at)
sondage_options   (id, sondage_id → sondages, libelle VARCHAR(100), position)   unique (sondage_id, position)
sondage_reponses  (sondage_id, adherent_id) PK composée, sondage_option_id → sondage_options, created_at
```

Choix à connaître :

- **Une seule réponse par personne** : garantie par la clé primaire `(sondage_id, adherent_id)`, même si deux clics arrivent en même temps. Une réponse ne se modifie pas.
- **Pas de secret** (contrairement aux bulletins de vote) : on garde qui a répondu quoi, pour afficher « Vous avez répondu… ». Seuls les totaux sont envoyés au front.
- **Pas d'état stocké** : un sondage est « terminé » quand `date_fin` est passée. Aucune tâche planifiée n'est nécessaire.
- **`created_at` = date de publication** : c'est elle qui place le sondage parmi les messages (`messages.date_envoi`).
- **La table `messages` n'est pas modifiée** (point 6 de la section 8 de `INTERFACE-MESSAGERIE.md`) : le front mélange les deux listes par date.
- Supprimer une conversation supprime ses sondages (`CASCADE`).

### Données de démo (`DemoSondages`)

À lancer après `DemoSocle` et `DemoMessagerie`. **Relançable** : il remet les sondages et le canal U15 à zéro.

Il ajoute le canal **« Équipe U15 »** (conversation 3) : Marc (1) modérateur, Léa (7, 14 ans) et Nathan (8, 15 ans) membres, pour montrer qu'un·e mineur·e peut répondre.

| id | Conversation | Question | État |
|---|---|---|---|
| 1 | Équipe U15 (canal) | Quel jour pour l'entraînement supplémentaire ? | Ouvert ; Léa a répondu, Nathan pas encore |
| 2 | Covoiturage Seniors (groupe) | Qui vient au repas d'après-match samedi ? | Ouvert, créé par Kevin ; Julie a répondu |
| 3 | Équipe Seniors (canal) | Quelle couleur pour le maillot extérieur ? | Terminé hier ; 3 réponses sur 4 |

---

## 3. Règles métier

| Action | Qui | Vérifications (`VerificateurSondages`) |
|---|---|---|
| Créer un sondage | **Même droit que publier un message** : modérateur·rice dans un canal, tout le monde dans un groupe de discussion | Question de 1 à 255 caractères ; **2 à 5 réponses** non vides, différentes (sans tenir compte des majuscules), de 100 caractères au plus ; fin dans le futur |
| Répondre | Tout membre de la conversation, **sans condition d'âge** | Sondage existant, pas terminé ; réponse appartenant au sondage ; une seule fois |
| Voir les résultats | Côté front : après avoir répondu, ou quand le sondage est terminé | – |

Les réponses vides envoyées par le formulaire sont ignorées (`["Oui", "Non", ""]` donne 2 réponses). Toutes les erreurs trouvées sont renvoyées ensemble.

Les droits se lisent avec `DepotMessagerie::participation()` de la messagerie, **sans la modifier**.

---

## 4. Façade PHP : `GestionSondages`

Namespace : `App\Libraries\Sondages`. Seul point d'entrée du module (identifiants en paramètres, pas de `for` / `if`, erreurs renvoyées en liste, pas d'exception).

```php
$sondages = new GestionSondages();

$sondages->getSondages(int $idConversation, int $idAdherent): array

/** @return Erreur[]  liste vide = succès */
$sondages->creerSondage(int $idAuteur, int $idConversation, string $question, array $options, string $dateFin): array

/** @return Erreur[]  liste vide = succès */
$sondages->repondre(int $idAdherent, int $idSondage, int $idOption): array
```

### Classes internes

| Classe | Rôle |
|---|---|
| `ServiceSondages` | Enchaîne vérification → enregistrement → diffusion ; met en forme le JSON |
| `VerificateurSondages` | Toutes les règles ; constantes `OPTIONS_MIN = 2`, `OPTIONS_MAX = 5` |
| `DepotSondages` | Toutes les requêtes SQL (création en transaction, réponse avec `INSERT IGNORE`) |
| `DiffuseurSondages` | Événements Pusher (voir section 6) |
| `Erreur`, `TypeErreur`, `ContexteErreur` | Même modèle que la messagerie |

`TypeErreur` : `PAS_MEMBRE`, `PAS_MODERATEUR`, `QUESTION_INVALIDE`, `NOMBRE_OPTIONS`, `OPTION_INVALIDE`, `OPTIONS_EN_DOUBLE`, `DATE_FIN_INVALIDE`, `SONDAGE_INCONNU`, `SONDAGE_TERMINE`, `OPTION_INCONNUE`, `DEJA_REPONDU`.
`ContexteErreur` : `CREATION`, `REPONSE`.

---

## 5. API REST

Comme la messagerie, l'adhérent·e connecté·e est envoyé·e dans la requête (connexion simulée pour la démo ; en production : compte Shield de la partie Adhésions).

| Méthode | Route | Corps JSON | Réponse |
|---|---|---|---|
| GET | `/api/conversations/{id}/sondages?adherent_id=8` | – | Sondages de la conversation, du plus ancien au plus récent |
| POST | `/api/conversations/{id}/sondages` | `{ "auteur_id": 1, "question": "...", "options": ["...", "..."], "date_fin": "2026-12-11T20:00" }` | `200 { ok: true, erreurs: [] }` ou `403 { ok: false, erreurs: [...] }` |
| POST | `/api/sondages/{id}/reponses` | `{ "adherent_id": 8, "option_id": 2 }` | Idem |

### Format d'un sondage

Contrairement aux messages, les nombres sont de vrais nombres et les booléens de vrais booléens.

```json
{
  "id": 1,
  "conversation_id": 3,
  "auteur_id": 1,
  "auteur": "Marc Dupont",
  "question": "Quel jour pour l'entraînement supplémentaire ?",
  "date_fin": "2026-12-11 20:00:00",
  "created_at": "2026-12-10 20:50:10",
  "termine": false,
  "nb_membres": 3,
  "nb_reponses": 2,
  "options": [
    { "id": 1, "libelle": "Mercredi 16 déc. · 17 h 30", "nb_reponses": 1 },
    { "id": 2, "libelle": "Samedi 19 déc. · 10 h 00", "nb_reponses": 1 },
    { "id": 3, "libelle": "Je ne peux pas", "nb_reponses": 0 }
  ],
  "ma_reponse": 2
}
```

`ma_reponse` : id de l'option choisie par `adherent_id`, ou `null`.

### Format d'une erreur

```json
{ "type": "DEJA_REPONDU", "contexte": "REPONSE", "detail": "Vous avez déjà répondu à ce sondage." }
```

---

## 6. Temps réel (Pusher)

Les événements passent sur **la chaîne de la messagerie** `conversation-{id}` (nom de chaîne inchangé) :

| Événement | Données | Quand |
|---|---|---|
| `nouveau-sondage` | Un sondage (format ci-dessus, **sans** `ma_reponse`) | Après une création réussie |
| `sondage-mis-a-jour` | Idem, avec les nouveaux totaux | Après une réponse enregistrée |

`ma_reponse` n'est pas envoyé, car il est propre à chaque personne : le front garde la sienne.

- **Sans clés Pusher** (`PUSHER_KEY` vide dans `backend/.env`), `DiffuseurSondages` n'envoie rien.
- **Si Pusher ne répond pas**, l'erreur est écrite dans `writable/logs` et le sondage reste enregistré. Aucune erreur 500 n'est renvoyée.
- En plus de Pusher, le front relit les sondages **toutes les 3 secondes** : la démo fonctionne sans clés et un sondage passe tout seul à « terminé ».

---

## 7. Frontend (`frontend/src/sondages/`)

| Fichier | Rôle |
|---|---|
| `useSondages.js` | Hook `useSondages(idConversation, idAdherent)` → `{ sondages, repondre, rafraichir }` : chargement, relecture toutes les 3 s, écoute Pusher |
| `CarteSondage.jsx` | Le sondage dans le fil : choix par boutons radio, puis barres de résultats et « Vous avez répondu… » |
| `CreerSondage.jsx` | Fenêtre « Créer un sondage » (`<dialog>`) ; plein écran sous 700 px |
| `fil.js` | `melanger(messages, sondages)` : une seule liste triée par date |
| `api.js` | `getSondages`, `creerSondage`, `repondreSondage` |
| `format.js` | Dates à la française (« ven. 11 déc. à 20 h 00 »), pourcentages, pluriels |
| `Icones.jsx` | Icônes SVG (info, coche, plus, croix) |
| `Sondages.css` | Styles ; toutes les classes commencent par `sondage-` |

### Ajouts dans `messagerie/Messagerie.jsx`

Ces ajouts ne retirent rien à la messagerie :

1. Imports des sondages.
2. `ADHERENTS` : comptes de démo Marc (1), Léa (7) et Nathan (8), pour le canal U15.
3. `Conversation` :
   - appel de `useSondages` ;
   - boucle d'affichage sur `melanger(messages, sondages)`, le rendu d'un message reste identique ;
   - défilement automatique aussi sur `sondages.length`.
4. Le bouton « + » (`bouton-plus`) devient **« Créer un sondage »**. Il n'est visible que pour qui peut publier, donc la même règle que pour la création côté serveur.

---

## 8. Pistes d'évolution

- Panneau « Infos du canal » des maquettes (modérateur·rice, membres, rappel « Les sondages sont ouverts… ») : il dépend de la mise en page de la messagerie, à voir avec Rayan.
- Clôturer un sondage avant sa date de fin (auteur·rice ou modérateur·rice) : ajouter `TypeErreur::PAS_AUTEUR` et une route `POST /api/sondages/{id}/cloturer`.
- Notifier les membres (« Sondage publié ») avec la partie notifications, quand elle existera.

Ce qu'il ne faut **pas** changer sans me prévenir : les routes `/api/.../sondages`, le format JSON d'un sondage, les noms des événements Pusher et la signature de la façade.
