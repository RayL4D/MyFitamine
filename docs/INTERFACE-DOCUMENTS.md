# Interface des Documents – MyFitamine

> Responsable : Matis BENASSE · Version 0.1 · 11/12/2026
> Ce document décrit ce que la partie Documents expose, pour qu'une autre partie puisse s'y brancher
> (par exemple **Adhésions** pour le droit à l'image, ou l'**Agenda** pour joindre un document à un événement).

---

## 1. Vue d'ensemble

| Couche | Techno | Emplacement |
|---|---|---|
| Base de données | MySQL (migration CodeIgniter) | `backend/app/Database/Migrations/2026-12-11-110000_CreerDocuments.php` |
| Logique métier | CodeIgniter 4 (PHP 8.2) | `backend/app/Libraries/Documents/` (façade `GestionDocuments`) |
| Stockage des fichiers | Encryption de CodeIgniter (EX-DOC-03) | `writable/uploads/documents/*.enc`, clé `encryption.key` du `.env` |
| API REST | Contrôleur CodeIgniter | `backend/app/Controllers/Api/Documents.php` + bloc `// Documents` de `app/Config/Routes.php` |
| Interface | React 19 + Vite (PWA), icônes `lucide-react` | `frontend/src/documents/` (onglet « Documents » déclaré dans `frontend/src/parties.js`) |
| Floutage des visages | `@mediapipe/tasks-vision` (détection dans le navigateur) | `frontend/src/documents/visages.js`, modèle et moteur dans `frontend/public/mediapipe/` |

Trajet d'un dépôt :

```
React (POST /api/documents, multipart) → Contrôleur Documents → Façade GestionDocuments → ServiceDocuments
   → VerificateurDocuments (droits, format, 20 Mo, droit à l'image) → CoffreFichiers (chiffrement)
   → DepotDocuments (MySQL : document + version 1 + journal)
```

Synchronisation entre appareils : chaque écran relit l'API toutes les **3 secondes**.

---

## 2. Modèle de données

```
adherents, groupes, groupe_membres   socle commun (voir docs/BASE-DE-DONNEES.md)
vue_adherents                        est_mineur et droit_image

documents            (id, titre, portee ENUM('club','groupe','bureau'), groupe_id NULL → groupes,
                      auteur_id → adherents, est_officiel, type_officiel, created_at, updated_at,
                      deleted_at  ← rempli = dans la corbeille)
document_versions    (id, document_id → documents, numero, fichier (nom du .enc), nom_original, mime, taille,
                      auteur_id → adherents, commentaire, image_verifiee_par → adherents, image_verifiee_le)
                      UNIQUE (document_id, numero)
demandes_suppression (id, document_id → documents, demandeur_id → adherents,
                      motif ENUM('erreur','obsolete','donnees_personnelles','image','autre'), explication,
                      statut ENUM('en_attente','refusee','acceptee','corrigee','cloturee'), reponse,
                      date_limite (demande + 7 jours), traitee_par → adherents, traitee_le)
journal_documents    (id, document_id NULL → documents, doc_titre, adherent_id → adherents, action, created_at)
```

Données de démo (seeder `DemoDocuments`, à lancer après `DemoSocle`, relançable) :

| id | Adhérent·e | Rôle dans la démo |
|---|---|---|
| 1 | Marc Dupont | Bureau, responsable U15 : documents officiels, photo U15 |
| 2 | Julie Lemoine | Bureau, responsable Seniors |
| 3 | Kevin Simon | Simple membre des Seniors (compte par défaut) |
| 4 | Camille Martin | Responsable Événementiel (sans être au bureau) |
| 7 | Léa Martin | Mineure, U15, **sans droit à l'image** : sa demande sur la photo U15 est en retard |
| 10 | Mamadou Diallo | Seniors : sa demande « données personnelles » en retard masque la liste des téléphones |
| 9 | Sophie Bernard | Aucun groupe : ne voit que les documents du club |

```bash
php spark migrate --all
php spark key:generate        # une fois : clé de chiffrement des fichiers
php spark db:seed DemoSocle
php spark db:seed DemoDocuments
```

---

## 3. Règles métier

| Règle | Où |
|---|---|
| Accès par portée : club = tous ; groupe = membres et responsable ; bureau = bureau. **403 même par lien direct** | `VerificateurDocuments::peutVoir` |
| Le bureau voit tout, y compris les documents masqués | idem |
| Formats PDF, Word, ODT, Excel, JPG, PNG ; **contenu réel vérifié** (type MIME) ; 20 Mo maximum | `verifierFichier` |
| Pas de données médicales : case obligatoire | `verifierDepot`, `verifierNouvelleVersion` |
| « Tout le club » : réservé au bureau, sauf les photos ; document officiel = bureau + portée club | `verifierDepot` |
| Photo : si des membres de l'espace n'ont pas le droit à l'image, confirmation obligatoire (absents ou floutés) | `verifierImage` |
| Nouvelle version : bureau, responsable du groupe ou auteur·rice ; les demandes en attente passent en « corrigée » | `ServiceDocuments::nouvelleVersion` |
| Demande de suppression : motif + explication (10 caractères min), une seule en attente par personne ; le document reste visible | `verifierDemande` |
| Bureau : refus ou suppression **toujours expliqués** au demandeur (10 caractères min) | `verifierReponse` |
| Retard : demande en attente depuis plus de 7 jours → « En retard » ; si le motif est « données personnelles », le document est **masqué** (sauf pour le bureau) | `DepotDocuments::estMasque` |
| Corbeille 30 jours ; seul le bureau restaure | `ServiceDocuments::restaurer` |
| Chaque action est écrite dans le journal | `DepotDocuments::journaliser` |

Erreurs : l'API répond `403` avec `{ ok: false, erreurs: [{ type, contexte, detail }] }` (enums `TypeErreur`, `ContexteErreur`).

---

## 4. API REST

Connexion simulée pour la démo : l'adhérent·e est donné·e par l'en-tête **`X-Adherent-Id`**
(en production, la partie Adhésions fournira l'adhérent connecté avec Shield).

| Méthode | URL | Corps | Réponse |
|---|---|---|---|
| GET | `/api/documents/adherents-demo` | | `{ adherents: [...], groupes: [...] }` |
| GET | `/api/documents` | | Documents visibles |
| GET | `/api/documents/{id}` | | Détail + versions (+ demandes en cours pour le responsable) ; 403 si pas d'accès |
| GET | `/api/documents/{id}/telecharger?version=2` | | Le fichier déchiffré |
| GET | `/api/documents/sans-droit-image?portee=groupe&groupe_id=2` | | Personnes sans droit à l'image |
| GET | `/api/documents/mes-demandes` | | Demandes de l'adhérent + réponse du bureau |
| GET | `/api/documents/bureau/demandes` \| `corbeille` \| `journal` | | Bureau uniquement |
| POST | `/api/documents` | multipart : `titre, portee, groupe_id, fichier, officiel, type_officiel, sans_sante, confirmation_image` | `{ ok, erreurs }` |
| POST | `/api/documents/{id}/versions` | multipart : `fichier, commentaire, sans_sante, confirmation_image` | `{ ok, erreurs }` |
| POST | `/api/documents/{id}/demandes` | `{ motif, explication }` | `{ ok, erreurs }` |
| POST | `/api/documents/{id}/supprimer` | `{ motif }` (bureau) | `{ ok, erreurs }` |
| POST | `/api/documents/{id}/restaurer` | (bureau) | `{ ok, erreurs }` |
| POST | `/api/documents/demandes/{id}/refuser` | `{ reponse }` (bureau) | `{ ok, erreurs }` |
| POST | `/api/documents/demandes/{id}/accepter` | `{ reponse }` = motif de la suppression (bureau) | `{ ok, erreurs }` |
| POST | `/api/documents/demandes/{id}/cloturer` | (bureau, demande « corrigée ») | `{ ok, erreurs }` |

---

## 5. Floutage des visages (droit à l'image)

- **Détection, pas reconnaissance** : MediaPipe (modèle BlazeFace) renvoie des rectangles autour des visages, sans savoir qui est qui (pas de données biométriques, RGPD art. 9).
- Le responsable clique sur les visages à flouter, ou encadre à la souris ceux que le modèle a ratés.
- Le floutage (mosaïque irréversible) est fait dans un `<canvas>` ; **seule la photo floutée est envoyée** au serveur.
- Tout tourne dans le navigateur, sans Internet : moteur `wasm` et modèle `.tflite` dans `frontend/public/mediapipe/`.

---

## 6. Configuration

- `.env` : `encryption.key` (générée par `php spark key:generate`). Sans clé, dépôt et téléchargement échouent.
- Taille des fichiers : `backend/public/.htaccess` monte la limite PHP à 25 Mo sous Apache (Docker). Sans Docker, régler `upload_max_filesize = 25M` et `post_max_size = 26M` dans le `php.ini`.
- Extension PHP `fileinfo` (vérification du type réel des fichiers) : présente par défaut.

## 7. Pour les autres parties

- **Adhésions** : `adherents.droit_image` et `date_naissance` sont lus par la partie Documents ; « Mes données » les affiche en lecture seule.
- Façade utilisable depuis une autre partie : `new \App\Libraries\Documents\GestionDocuments()` (méthodes listées dans `GestionDocuments.php`).
