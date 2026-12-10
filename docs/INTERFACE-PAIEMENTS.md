# Interface des Paiements – MyFitamine

> Responsable : Kevin SIMON · Version 0.1 · 10/12/2026
> Ce document décrit ce que la partie Paiements expose (EX-PA-01, 02, 03), pour qu'une autre partie
> puisse s'y brancher sans modifier le code existant.

---

## 1. Vue d'ensemble

| Couche | Techno | Emplacement |
|---|---|---|
| Base de données | MySQL (migration CodeIgniter) | `backend/app/Database/Migrations/2026-12-10-220000_CreerPaiements.php` |
| Logique métier | CodeIgniter 4 (PHP 8.2) | `backend/app/Libraries/Paiements/` |
| API REST | Contrôleur CodeIgniter | `backend/app/Controllers/Api/Paiements.php` + bloc `// Paiements` de `app/Config/Routes.php` |
| Interface | React 19 + Vite (PWA) | `frontend/src/paiements-agenda/Paiements.jsx` (onglet « Paiements » dans `frontend/src/parties.js`) |
| Modèle du tableur | Fichier Excel | `frontend/public/modele_paiements.xlsx` |

Trajet d'une saisie :

```
React (POST /api/paiements) → Contrôleur Paiements → Façade GestionPaiements → ServicePaiements
   → VerificateurPaiements (règles) → DepotPaiements (MySQL)
```

Le tableur est lu et écrit sans librairie externe (`LecteurXlsx`, `EcrivainXlsx`) : un `.xlsx` est un zip de fichiers XML. Il faut l'extension PHP `zip` (déjà dans l'image Docker ; sous WAMP : PHP → Extensions PHP → `php_zip`).

---

## 2. Modèle de données

```
adherents, vue_adherents    socle commun (voir docs/BASE-DE-DONNEES.md)

tarifs       (id, libelle, montant, saison)                 ex. Adulte 40 €, saison 2026-2027
cotisations  (id, adherent_id UNIQUE → adherents, tarif_id → tarifs, formule ENUM('annuelle','mensuelle'))
paiements    (id, adherent_id → adherents, date_paiement, montant > 0, periode NULL,
              origine ENUM('saisie','import_excel'))
v_cotisations (vue) adherent_id, nom, prenom, statut, formule, montant_du, montant_paye,
              reste_a_payer, etat ('Non payé' | 'Partiel' | 'À jour')
```

- Le tarif et la formule sont dans `cotisations`, pas dans `adherents` (décision 6 de BASE-DE-DONNEES.md).
- Paiements en espèces uniquement. Un paiement ne peut pas dépasser le reste à payer.
- **Doublon** = même adhérent, même date, même montant : refusé à la saisie, ignoré à l'import (on peut réimporter le même fichier).
- Un adhérent parti (`deleted_at` rempli) disparaît de `v_cotisations` mais garde ses paiements.

Données de démo (seeder `DemoPaiements`, à lancer après `DemoSocle`, relançable) : 3 tarifs, une cotisation par adhérent du socle, des paiements qui couvrent les trois états. Julie (2) a déjà payé le 05/11 : en important `modele_paiements.xlsx`, cette ligne sort en « déjà enregistrée ».

---

## 3. Façade `GestionPaiements`

Seul point d'entrée (`App\Libraries\Paiements\GestionPaiements`). Les actions sont réservées au bureau (`adherents.est_bureau`).

| Méthode | Rôle | Retour |
|---|---|---|
| `getCotisations()` | État de la cotisation de chaque adhérent actif | lignes de `v_cotisations` |
| `getHistorique(int $idAdherent)` | Paiements d'un adhérent, du plus récent au plus ancien | lignes de `paiements` |
| `creerPaiement(int $idAuteur, int $idAdherent, string $date, string $montant, string $periode)` | EX-PA-03 | `Erreur[]` |
| `modifierPaiement(int $idAuteur, int $idPaiement, int $idAdherent, string $date, string $montant, string $periode)` | EX-PA-03 (l'ancien montant est remis au reste) | `Erreur[]` |
| `supprimerPaiement(int $idAuteur, int $idPaiement)` | EX-PA-03 | `Erreur[]` |
| `importerTableur(int $idAuteur, string $chemin, string $extension)` | EX-PA-01 / 03 | `['erreurs' => Erreur[], 'rapport' => {importes, doublons, refuses: [{ligne, raison}]}]` |
| `exporterTableur(int $idAuteur)` | EX-PA-02 : onglets « Paiements » (réimportable) et « Adhérents » | `['erreurs' => Erreur[], 'fichier' => chemin .xlsx temporaire]` |

Une liste d'erreurs vide = succès. Chaque `Erreur` donne `{ type, contexte, detail }` :

| `TypeErreur` | Quand |
|---|---|
| `PAS_BUREAU` | L'auteur n'est pas au bureau |
| `ADHERENT_INCONNU` | Adhérent inconnu, parti ou sans cotisation |
| `PAIEMENT_INCONNU` | Le paiement à modifier ou supprimer n'existe pas |
| `DATE_INVALIDE`, `MONTANT_INVALIDE`, `PERIODE_INVALIDE` | Champ vide ou incorrect |
| `DEPASSEMENT` | Le montant dépasse le reste à payer |
| `DOUBLON` | Même adhérent, même date, même montant |
| `FICHIER_INVALIDE` | Pas un `.xlsx`, ou fichier illisible |
| `ECHEC_ENREGISTREMENT` | Erreur de la base |

`ContexteErreur` : `SAISIE`, `MODIFICATION`, `SUPPRESSION`, `IMPORT`, `EXPORT`.

---

## 4. API REST

Connexion simulée : en-tête `X-Adherent-Id` ; sans en-tête, c'est Marc (1, bureau). Réponse des actions : `200 { ok: true, erreurs: [] }` ou `403 { ok: false, erreurs: [...] }`.

| Méthode | Route | Corps / réponse |
|---|---|---|
| GET | `/api/cotisations` | liste de `v_cotisations` |
| GET | `/api/adherents/{id}/paiements` | historique |
| POST | `/api/paiements` | `{ adherent_id, date_paiement: "AAAA-MM-JJ", montant, periode }` |
| PUT | `/api/paiements/{id}` | même corps |
| DELETE | `/api/paiements/{id}` | |
| POST | `/api/paiements/import` | formulaire multipart, champ `fichier` → `{ ok, erreurs, rapport }` |
| GET | `/api/paiements/export` | téléchargement `MyFitamine_Paiements_AAAA-MM-JJ.xlsx` |

Format du tableur (onglet 1) : `N° adhérent | Date (JJ/MM/AAAA ou date Excel) | Montant (€) | Période`, en-tête en ligne 1.
