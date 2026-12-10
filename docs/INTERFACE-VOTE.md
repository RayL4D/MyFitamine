# Interface du Vote – MyFitamine

> Responsable : François SINER · Version 0.1 · 10/12/2026
> Ce document décrit ce que la partie Vote expose (EX-VOT-01, 02, 03), pour qu'une autre partie
> (par exemple **Propositions**) puisse s'y brancher sans modifier le code existant.

---

## 1. Vue d'ensemble

| Couche | Techno | Emplacement |
|---|---|---|
| Base de données | MySQL (migration CodeIgniter) | `backend/app/Database/Migrations/2026-12-10-094949_CreerVote.php` |
| Logique métier | CodeIgniter 4 (PHP 8.2) | `backend/app/Libraries/Vote/` |
| API REST | Contrôleur CodeIgniter | `backend/app/Controllers/Api/Vote.php` + bloc `// Vote` de `app/Config/Routes.php` |
| Horloge système | Commande Spark | `backend/app/Commands/CloturerVotes.php` (`php spark votes:cloturer`) |
| Interface | React 19 + Vite (PWA), CSS simple | `frontend/src/vote/` (onglet « Votes » déclaré dans `frontend/src/parties.js`) |

Trajet d'un vote :

```
React (POST /api/votes/{id}/bulletins) → Contrôleur Vote → Façade GestionVote → ServiceVotes
   → VerificateurVote (règles) → DepotVote (MySQL, transaction « a voté » + bulletin)
```

Synchronisation entre appareils : chaque écran relit `GET /api/votes` toutes les **3 secondes**.

---

## 2. Modèle de données

```
adherents, groupes, groupe_membres   socle commun (voir docs/BASE-DE-DONNEES.md)
vue_adherents                        âge calculé (règle des 16 ans)

parametres_association (id, nom_association, quorum_num/den, majorite_num/den, age_minimum_vote)
votes                  (id, titre, description, portee ENUM('groupe','association'),
                        proposition_id NULL, groupe_id NULL → groupes, cree_par → adherents,
                        date_debut, date_fin, quorum_num/den, majorite_num/den,
                        etat ENUM('a_venir','ouvert','valide','rejete'))
votants_autorises      (vote_id, adherent_id) PK composée, a_vote BOOLEAN, date_vote
bulletins              (id, vote_id, choix ENUM('pour','contre'))   ← aucun lien avec l'adhérent
```

Choix à connaître :

- **Règles figées** : quorum et majorité sont **recopiés** dans `votes` à la création. Si le bureau change les règles, les votes déjà créés gardent les leurs.
- **Fractions exactes** : 2/3 est stocké `2` et `3`, jamais `0,66`. Les calculs se font en entiers :
  quorum atteint si `participants × den ≥ autorisés × num`, majorité si `pour × den ≥ participants × num`.
- **Liste des votants figée** à la création : adhérent·es actif·ves d'au moins 16 ans **à la date de début**, limité·es aux membres du groupe pour un vote de groupe.
- **Vote secret** : `votants_autorises` dit *qui a voté*, `bulletins` dit *quoi*, sans lien entre les deux (pas de date dans `bulletins`). Limite connue : l'ordre des `id` de `bulletins` suit l'ordre des votes.
- **`proposition_id` sans clé étrangère** pour l'instant : la table `propositions` appartient à la partie Propositions, pas encore fusionnée (voir section 8).

Données de démo (seeder `DemoVote`, à lancer après `DemoSocle`, relançable) :

| id | Adhérent·e | Rôle dans la démo |
|---|---|---|
| 1 | Marc Dupont | Bureau : règles et votes de l'association |
| 2 | Julie Lemoine | Bureau, responsable Seniors : votes du groupe Seniors |
| 3 | Kevin Simon | Simple membre des Seniors (compte par défaut) |
| 7, 8 | Léa Martin (14 ans), Nathan Moreau (15 ans) | Ne peuvent pas voter |

| id | Vote | Portée | État | Ont voté |
|---|---|---|---|---|
| 1 | Hausse de la cotisation de 5 € | association | ouvert | 4 sur 8 (quorum 3/4 = 6) |
| 2 | Achat de maillots | groupe Seniors | ouvert | 1 sur 4 |
| 3 | Tournoi de fin de saison | association | à venir | 0 sur 8 |
| 4 | Achat d'un minibus | association | validé | 7 sur 8 (5 pour, 2 contre) |

Réinitialiser : `php spark migrate:refresh --all`, puis `php spark db:seed DemoSocle` et `php spark db:seed DemoVote`.
Remettre seulement les votes à zéro : `php spark db:seed DemoVote`.

---

## 3. Règles métier

| Action | Qui | Vérifications (`VerificateurVote`) |
|---|---|---|
| Voir un vote | Tout le monde pour l'association ; membres du groupe pour un vote de groupe | – |
| Voter | Votant·e autorisé·e | Vote ouvert et dans ses dates, 16 ans au début du vote, dans la liste, une seule fois |
| Créer un vote de l'association | Bureau (`adherents.est_bureau`) | Intitulé, dates (fin après début, fin future), au moins un votant |
| Créer un vote de groupe | Responsable du groupe (`groupes.responsable_id`) | Idem |
| Modifier les règles | Bureau | Fractions 1/2, 2/3 ou 3/4 |
| Ouvrir / clôturer | Horloge système (`votes:cloturer`) | « à venir » → « ouvert » à la date de début ; « ouvert » → « validé » ou « rejeté » à la date de fin |

Le résultat (pour / contre) n'est envoyé qu'**après la clôture**.

---

## 4. Façade PHP : `GestionVote`

Namespace : `App\Libraries\Vote`. Seul point d'entrée du module (identifiants en paramètres, pas de `for` / `if`, erreurs renvoyées en liste, pas d'exception).

```php
$vote = new GestionVote();

// Consultation
$vote->getVotes(int $idAdherent): array
$vote->getParametres(): array
$vote->getAdherentsDemo(): array
$vote->getGroupesResponsable(int $idAdherent): array
$vote->getApercuVotants(string $portee, ?int $idGroupe, string $dateDebut): array

// Actions : liste d'Erreur, vide = succès
$vote->voter(int $idAdherent, int $idVote, string $choix): array
$vote->creerVote(int $idCreateur, string $portee, ?int $idGroupe, string $titre, string $description, string $dateDebut, string $dateFin): array
$vote->modifierParametres(int $idAdherent, int $quorumNum, int $quorumDen, int $majoriteNum, int $majoriteDen): array

// Horloge système
$vote->cloturerVotes(): array   // ['ouverts' => [...], 'clotures' => [...]]
```

### Classes internes

| Classe | Rôle |
|---|---|
| `ServiceVotes` | Enchaîne vérification → enregistrement ; met en forme les votes pour le front |
| `VerificateurVote` | Toutes les règles ; renvoie des `Erreur[]` |
| `DepotVote` | Toutes les requêtes SQL (lit le socle, écrit les tables du Vote) |
| `CompteurResultat` | Quorum et majorité, en entiers |
| `Erreur`, `TypeErreur`, `ContexteErreur` | Même modèle que la Messagerie |

`TypeErreur` : `ADHERENT_INCONNU`, `PAS_BUREAU`, `PAS_RESPONSABLE`, `VOTE_INCONNU`, `VOTE_FERME`, `TROP_JEUNE`, `PAS_AUTORISE`, `DEJA_VOTE`, `CHOIX_INVALIDE`, `FRACTION_INVALIDE`, `PORTEE_INVALIDE`, `TITRE_INVALIDE`, `DATES_INVALIDES`, `AUCUN_VOTANT`, `ECHEC_ENREGISTREMENT`.
`ContexteErreur` : `VOTE`, `CREATION`, `PARAMETRES`.

---

## 5. API REST

Base : `/api/votes`. **Connexion simulée** pour la démo : l'adhérent·e connecté·e est envoyé·e dans l'en-tête `X-Adherent-Id` (en production : compte Shield de la partie Adhésions).

| Méthode | Route | Corps JSON | Réponse |
|---|---|---|---|
| GET | `/api/votes` | – | Votes visibles par l'adhérent·e |
| GET | `/api/votes/parametres` | – | Règles en vigueur |
| PUT | `/api/votes/parametres` | `{ "quorum": {"num":2,"den":3}, "majorite": {"num":2,"den":3} }` | `200 { ok, erreurs }` ou `403` |
| GET | `/api/votes/adherents-demo` | – | Personnes du sélecteur « Connecté en tant que » |
| GET | `/api/votes/mes-groupes` | – | Groupes dont l'adhérent·e est responsable |
| GET | `/api/votes/apercu-votants?portee=groupe&groupe_id=1&date_debut=2026-12-14T08:00` | – | `{ autorises, moinsDeAgeMin, ageMinimum }` |
| POST | `/api/votes` | `{ "portee": "association", "groupe_id": null, "titre": "...", "description": "...", "date_debut": "2026-12-14T08:00", "date_fin": "2026-12-21T23:59" }` | `200 { ok, erreurs }` ou `403` |
| POST | `/api/votes/{id}/bulletins` | `{ "choix": "pour" }` | `200 { ok, erreurs }` ou `403` |

### Format d'un vote

```json
{
  "id": 1, "titre": "Hausse de la cotisation de 5 €…", "description": "…",
  "portee": "association", "groupeNom": null, "creePar": "Créé par le bureau · Marc D.",
  "dateDebut": "2026-12-07T08:00:00", "dateFin": "2026-12-17T23:59:00",
  "quorum": { "num": 3, "den": 4 }, "majorite": { "num": 2, "den": 3 },
  "etat": "ouvert", "nbVotantsAutorises": 8, "nbParticipants": 4,
  "peutVoter": true, "aVote": false, "dateMonVote": null,
  "resultat": null
}
```

`resultat` n'est rempli qu'après la clôture : `{ "pour": 5, "contre": 2, "quorumAtteint": true, "majoriteAtteinte": true }`.

### Format d'une erreur

```json
{ "type": "DEJA_VOTE", "contexte": "VOTE", "detail": "Vous avez déjà voté." }
```

---

## 6. Horloge système

```bash
php spark votes:cloturer                                       # une fois (démo)
while true; do php spark votes:cloturer; sleep 30; done        # en boucle pendant l'oral
```

En production : `codeigniter4/tasks` et une tâche cron toutes les minutes (pas encore installé).

---

## 7. Frontend (`frontend/src/vote/`)

| Fichier | Rôle |
|---|---|
| `Vote.jsx` (export par défaut) | État, choix de l'écran, synchronisation toutes les 3 s, sélecteur « Connecté en tant que » |
| `api.js` | Seul fichier qui appelle l'API (`getVotes`, `voter`, `creerVote`, `modifierParametres`…) |
| `format.js` | Dates à la française (« Mer. 10 déc. · 18 h 30 »), fractions |
| `VoteCarte.jsx`, `Badges.jsx`, `BarreResultat.jsx` | Liste des votes |
| `VoteDetail.jsx` | Détail et vote (confirmation dans une fenêtre `<dialog>`) |
| `VoteResultat.jsx` | Résultat d'un vote clôturé |
| `ReglesValidation.jsx`, `ReglesForm.jsx` | Règles (bureau) |
| `CreerVoteForm.jsx` | Création d'un vote |
| `Vote.css` | Styles ; toutes les classes commencent par `vote-` pour ne pas gêner les autres parties |

Les couleurs viennent de `src/App.css` ; les couleurs propres au vote (vert, orange, violet de la charte) sont définies sous `.vote` uniquement.

---

## 8. Points d'extension

**Propositions** (décision 5 de `BASE-DE-DONNEES.md`) : une fois la partie Propositions fusionnée,

1. nouvelle migration : clé étrangère `votes.proposition_id` → `propositions.id` (`ON DELETE SET NULL`) ;
2. `DepotVote` : lire les propositions `bloquee` du groupe pas encore soumises à un vote, et les renvoyer dans `getGroupesResponsable()` (champ `propositions`, vide pour l'instant) ;
3. `VerificateurVote::verifierCreation()` : exiger une proposition bloquée du groupe pour un vote de groupe ;
4. clôture : passer la proposition à `validee` ou `rejetee`, **par la façade de la partie Propositions**.

En attendant, un vote de groupe a un intitulé libre.

Ce qu'il ne faut **pas** changer sans me prévenir : les routes `/api/votes/...`, le format JSON d'un vote, la signature de la façade et la table `bulletins` (secret du vote).
