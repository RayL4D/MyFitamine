# Base de données MyFitamine

> Version 0.2 · 10/12/2026 · Décisions prises en section 6 : pour en changer une, en discuter en groupe puis mettre ce document à jour.
> Construite à partir des bases de démo des 6 parties : Adhésions, Paiements & Agenda, Documents, Votes, Propositions, Messagerie.

## 1. Principe

Toutes les parties avaient recréé leur propre table d'adhérents (`adherents`, `profil`, `demo_users`, `Adherent`…) et, pour 4 d'entre elles, leur propre table de groupes. Dans l'application commune, ces données n'existent **qu'une fois** :

- le **socle** (`adherents`, `groupes`, `groupe_membres`) est créé par une seule migration commune, `CreerSocle` ;
- chaque partie ne crée que **ses propres tables**, reliées au socle par des clés étrangères vers `adherents.id` et `groupes.id` ;
- les comptes de connexion (identifiant, mot de passe) sont gérés par la partie **Adhésions** avec la librairie CodeIgniter Shield. Aucune autre partie ne stocke de mot de passe.

## 2. Conventions

| Sujet | Règle | Exemple |
|---|---|---|
| Tables | Français, minuscules, `snake_case`, au pluriel | `adherents`, `document_versions` |
| Clé primaire | `id`, `INT UNSIGNED AUTO_INCREMENT` | |
| Clé étrangère | `<table au singulier>_id`, même type que la clé visée | `adherent_id`, `groupe_id` |
| Lien vers une personne | Toujours `adherents.id`. Un nom de rôle est possible s'il précise le sens | `auteur_id`, `cree_par`, `traitee_par` → `adherents.id` |
| `user_id` | Réservé au compte Shield (`users.id`), utilisé seulement par la partie Adhésions | |
| Dates de suivi | `created_at`, `updated_at`, `deleted_at` (gérées par les modèles CodeIgniter) | à la place de `cree_le`, `modifie_le` |
| Booléens | Préfixe `est_` ou `a_` | `est_bureau`, `a_vote` |
| Valeurs d'`ENUM` | Minuscules, sans accents | `en_edition`, `presentiel` |
| Migrations | Une par sujet, nom préfixé par la date. On ne modifie **jamais** une migration déjà partagée : on en ajoute une nouvelle | `2026-12-10-084803_CreerMessagerie.php` |
| Données de démo | Un seeder `Demo<Partie>` qui réutilise les personnes et groupes de `DemoSocle` | `DemoMessagerie` |
| Compatibilité | MySQL 8 (Docker) **et** MariaDB (WAMP, XAMPP). Pas de colonne calculée sur une colonne de clé étrangère en `CASCADE` : MySQL 8 la refuse | |

## 3. Le socle commun

Migration : `backend/app/Database/Migrations/2026-12-01-000001_CreerSocle.php` (datée du 1er décembre pour passer avant celles des parties).

```mermaid
erDiagram
    adherents {
        int id PK
        int user_id UK "compte Shield (partie Adhésions), NULL possible"
        varchar nom
        varchar prenom
        varchar email UK
        varchar telephone "NULL possible"
        date date_naissance
        bool droit_image
        bool est_bureau
        date date_inscription
        datetime deleted_at "rempli = a quitté l'association"
    }
    groupes {
        int id PK
        varchar nom UK
        enum type "equipe | travail"
        int responsable_id FK "un seul responsable par groupe"
    }
    groupe_membres {
        int groupe_id PK, FK
        int adherent_id PK, FK
        datetime date_entree
    }
    adherents ||--o{ groupe_membres : "appartient à"
    groupes ||--o{ groupe_membres : "contient"
    adherents |o--o{ groupes : "est responsable de"
```

| Table | Rôle | Remplace |
|---|---|---|
| `adherents` | Profil de chaque adhérent·e | `profil` (Adhésions), `adherents` (Paiements, Propositions, Messagerie), `demo_users` (Documents), `Adherent` (Votes) |
| `groupes` | Équipes sportives et groupes de travail | `groupes_travail` (Paiements), `groupes` (Documents, Propositions), `Groupe` (Votes) |
| `groupe_membres` | Qui fait partie de quel groupe | `groupe_membres` (Paiements, Propositions), `membres` (Documents), `Appartenance` (Votes) |
| `vue_adherents` (vue) | Adhérent·es actif·ves avec `age` et `est_mineur` calculés | Les calculs d'âge des parties Votes et Documents |

- Un adhérent qui quitte l'association n'est **pas supprimé** : on remplit `deleted_at`. Ses messages, paiements et documents restent dans l'historique.
- `est_bureau` remplace `role = 'bureau'` (Paiements, Documents) et `estBureau` (Votes).
- « Responsable » se lit dans `groupes.responsable_id`. Le ou la responsable figure aussi dans `groupe_membres`.
- Pour lire l'âge ou savoir si quelqu'un est mineur, utiliser la vue : `SELECT * FROM vue_adherents WHERE est_mineur = 1`.

## 4. Vue d'ensemble : qui possède quelle table

```mermaid
erDiagram
    adherents ||--o{ groupe_membres : ""
    groupes ||--o{ groupe_membres : ""
    users |o--o| adherents : "user_id"
    users ||--o{ invitation : ""
    tarifs ||--o{ cotisations : ""
    adherents ||--o| cotisations : ""
    adherents ||--o{ paiements : ""
    groupes |o--o{ evenements : ""
    adherents ||--o{ evenements : "cree_par"
    groupes |o--o{ documents : ""
    documents ||--|{ document_versions : ""
    documents ||--o{ demandes_suppression : ""
    groupes ||--o{ propositions : ""
    propositions |o--o{ votes : ""
    votes ||--|{ votants_autorises : ""
    votes ||--o{ bulletins : ""
    conversations ||--o{ participations : ""
    adherents ||--o{ participations : ""
    conversations ||--o{ messages : ""
    conversations ||--o{ sondages : ""
    sondages ||--|{ sondage_options : ""
    sondages ||--o{ sondage_reponses : ""
```

| Partie | Tables propres (dans sa migration) | Liens vers le socle |
|---|---|---|
| **Socle** | `adherents`, `groupes`, `groupe_membres`, vue `vue_adherents` | |
| **Adhésions** | Tables de Shield (`users`, `auth_*`, `settings`), `invitation` | `adherents.user_id` → `users.id` |
| **Paiements & Agenda** | `tarifs`, `cotisations`, `paiements`, `evenements`, vue `v_cotisations` | `adherent_id`, `cree_par`, `groupe_id` |
| **Documents** | `documents`, `document_versions`, `demandes_suppression`, `journal_documents` | `auteur_id`, `image_verifiee_par`, `traitee_par`, `groupe_id` |
| **Votes** | `parametres_association`, `votes`, `votants_autorises`, `bulletins` | `cree_par`, `adherent_id`, `groupe_id`, `proposition_id` |
| **Propositions** | `propositions` | `groupe_id`, `auteur_id`, `modifie_par` |
| **Messagerie** | `conversations`, `participations`, `messages` | `adherent_id`, `auteur_id` |
| **Sondages** (dans la messagerie) | `sondages`, `sondage_options`, `sondage_reponses` | `auteur_id`, `adherent_id`, `conversation_id` |

## 5. Données de démo communes (`DemoSocle`)

```bash
php spark migrate --all
php spark db:seed DemoSocle        # toujours en premier
php spark db:seed Demo<Partie>     # puis les seeders des parties
```

| id | Adhérent·e | Né·e le | Particularité |
|---|---|---|---|
| 1 | Marc Dupont | 12/04/1978 | Bureau, responsable U15 |
| 2 | Julie Lemoine | 03/06/1990 | Bureau, responsable Seniors, membre Événementiel |
| 3 | Kevin Simon | 17/02/1998 | Seniors |
| 4 | Camille Martin | 21/10/1985 | Responsable Événementiel |
| 5 | Karim Durand | 09/01/1993 | Événementiel, **pas de droit à l'image** |
| 6 | Hugo Dubois | 30/03/2004 | Seniors |
| 7 | Léa Martin | 14/05/2012 | **Mineure**, U15, **pas de droit à l'image** |
| 8 | Nathan Moreau | 02/09/2011 | **Mineur**, U15 |
| 9 | Sophie Bernard | 01/12/1988 | **Aucun groupe** |
| 10 | Mamadou Diallo | 20/06/2001 | Seniors |

| id | Groupe | Type | Responsable | Membres |
|---|---|---|---|---|
| 1 | Seniors | équipe | Julie (2) | 2, 3, 6, 10 |
| 2 | U15 | équipe | Marc (1) | 1, 7, 8 |
| 3 | Événementiel | travail | Camille (4) | 4, 5, 2 |

Adresses e-mail : `prenom.nom@example.com` (sans accents).

## 6. Décisions prises

Chaque décision reprend ce que la majorité des parties avait déjà construit.

| # | Sujet | Décision | Pourquoi |
|---|---|---|---|
| 1 | Connexion | **Shield** (partie Adhésions) gère les comptes et les mots de passe, avec l'e-mail comme identifiant. Les autres parties ne stockent ni `pseudo` ni `mot_de_passe`. | La partie Adhésions l'utilise déjà (invitations, connexions) ; c'est la librairie officielle de CodeIgniter 4 et elle hache les mots de passe. |
| 2 | E-mail | `adherents.email` est la même adresse que l'identifiant Shield. La partie Adhésions renseigne les deux à la création du compte. | Les parties Votes et Paiements ont besoin de l'e-mail sans dépendre des tables internes de Shield. |
| 3 | Responsable de groupe | **Un seul responsable par groupe** : `groupes.responsable_id`. | Les parties Paiements (`responsable_id`) et Propositions (un responsable unique imposé par la base) l'avaient déjà ; les parties Documents et Votes n'utilisent qu'un responsable dans leurs données. |
| 4 | Bureau | Un booléen `adherents.est_bureau`. | Même information que `role = 'bureau'` (Paiements, Documents) et `estBureau` (Votes). |
| 5 | Propositions | **Une seule table `propositions`**, créée par la partie Propositions, avec `etat` parmi `en_edition`, `bloquee`, `validee`, `rejetee`. La partie Votes s'y relie par `votes.proposition_id` (vide pour un vote sans proposition). | Les deux parties décrivaient la même chose : une proposition rédigée par un groupe, puis soumise au vote. |
| 6 | Cotisation | Le tarif et la formule d'un adhérent vont dans une table `cotisations` de la partie Paiements, pas dans `adherents`. | Seule la partie Paiements s'en sert. |
| 7 | Paramètres de l'association | Quorum, majorité et âge minimum de vote restent dans la partie Votes (`parametres_association`). | Seule la partie Votes s'en sert pour l'instant. |
| 8 | Âge et minorité | Calculés par la vue `vue_adherents` à partir de `date_naissance`, jamais stockés. | Un âge stocké devient faux chaque année ; les parties Votes et Documents en ont besoin. |
| 9 | Départ d'un adhérent | On remplit `deleted_at` au lieu de supprimer la ligne. | L'historique des messages, paiements, documents et votes reste cohérent. |
| 10 | Conversations de la messagerie | La messagerie garde ses propres participants (`participations`) et ses modérateurs, indépendamment des groupes du socle. | Un groupe de discussion (ex. covoiturage) ne correspond pas forcément à une équipe. |
| 11 | Sondages | Les sondages ont leurs propres tables (`sondages`, `sondage_options`, `sondage_reponses`), reliées à `conversations` : la table `messages` n'est pas modifiée. Pas de condition d'âge pour répondre. | Un sondage est consultatif et ouvert aux moins de 16 ans ; la messagerie reste inchangée (voir [INTERFACE-SONDAGES.md](INTERFACE-SONDAGES.md)). |

## 7. Ce que chaque partie doit adapter

À faire **après la fusion du socle dans `alpha`**, sur sa branche `feat/...`, dans une nouvelle migration.

**Adhésions**
- [ ] Ajouter Shield au projet commun : `composer require codeigniter4/shield`, puis `php spark shield:setup`.
- [ ] Remplacer `profil` par `adherents` (mêmes colonnes : `nom`, `prenom`, `date_naissance`, `droit_image`, plus `user_id`).
- [ ] Nouvelle migration : clé étrangère `adherents.user_id` → `users.id` (`ON DELETE SET NULL`).
- [ ] `invitation` reste liée à `users.id`.

**Paiements & Agenda** : fait dans la branche `feat/KS_PaiementsAgenda_0001` (migrations `CreerPaiements` et `CreerAgenda`, voir [INTERFACE-PAIEMENTS.md](INTERFACE-PAIEMENTS.md) et [INTERFACE-AGENDA.md](INTERFACE-AGENDA.md)).
- [x] Ne plus créer `adherents` : `paiements.adherent_id` et `evenements.cree_par` pointent vers le socle.
- [x] Créer `cotisations` (`adherent_id` unique, `tarif_id`, `formule`) et adapter la vue `v_cotisations` (adhérents actifs seulement).
- [x] Remplacer `groupes_travail` et `groupe_membres` par ceux du socle : `evenements.groupe_id` → `groupes.id`. Un adhérent voit les événements des groupes dont il est membre (`groupe_membres`), le bureau les voit tous.
- [x] `role = 'bureau'` → `adherents.est_bureau` ; `evenements.annule` → `est_annule` (convention des booléens).
- [x] Contraintes `CHECK` posées avec `$this->db->query(...)` : `paiements.montant > 0`, `evenements.fin > debut`.

**Documents** : fait dans la branche `feat/MB_Documents_0002` (migration `CreerDocuments`, voir [INTERFACE-DOCUMENTS.md](INTERFACE-DOCUMENTS.md)).
- [x] Ne plus créer `demo_users`, `groupes` ni `membres`.
- [x] `auteur_id`, `demandeur_id` (ex-`user_id`), `traitee_par`, `image_verifiee_par` → `adherents.id` ; `groupe_id` → `groupes.id`.
- [x] Rôle `bureau` → `adherents.est_bureau` ; `responsable` → `groupes.responsable_id` ; `mineur` et `droit_image` → `vue_adherents`. La colonne `demo` est supprimée : c'est `DemoSocle` qui fournit les profils de démo.

**Votes** : fait dans la branche `feat/FS_Vote_0001` (migration `CreerVote`, voir [INTERFACE-VOTE.md](INTERFACE-VOTE.md)).
- [x] Ne plus créer `Adherent`, `Groupe` ni `Appartenance`. Supprimer la migration `AjouterBureauAdherent` (`est_bureau` est déjà dans le socle).
- [x] Âge du votant : `vue_adherents` (âge calculé à la date de début du vote).
- [ ] `votes.proposition_id` → `propositions.id`, selon la décision 5 : colonne prête, clé étrangère à ajouter par une nouvelle migration quand la partie Propositions sera fusionnée.

**Propositions**
- [ ] Ne plus créer `adherents`, `groupes` ni `groupe_membres`.
- [ ] Rôle `responsable` → `groupes.responsable_id` (la colonne calculée `groupe_resp` n'est plus nécessaire).
- [ ] `cree_le`, `modifie_le` → `created_at`, `updated_at` ; compléter `etat` selon la décision 5.

**Messagerie** : fait dans la branche `feat/RL_Messagerie_0002`.
- [x] Ne plus créer `adherents` dans `CreerMessagerie` ; clés étrangères vers le socle.
- [x] `DemoMessagerie` : Julie = 2 (modératrice du canal Seniors), Kevin = 3.

**Sondages** : fait dans la branche `feat/FS_Sondages_0001` (migration `CreerSondages`, voir [INTERFACE-SONDAGES.md](INTERFACE-SONDAGES.md)).
- [x] Nouvelle migration, sans toucher à `CreerMessagerie` ; clés étrangères vers `conversations` et `adherents`.
- [x] `DemoSondages` : ajoute le canal « Équipe U15 » (conversation 3 : Marc modérateur, Léa et Nathan) et 3 sondages.
