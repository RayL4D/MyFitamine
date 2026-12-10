# Interface de l'Agenda – MyFitamine

> Responsable : Kevin SIMON · Version 0.1 · 10/12/2026
> Ce document décrit ce que la partie Agenda expose (EX-AG-01, 02), pour qu'une autre partie
> puisse s'y brancher sans modifier le code existant.

---

## 1. Vue d'ensemble

| Couche | Techno | Emplacement |
|---|---|---|
| Base de données | MySQL (migration CodeIgniter) | `backend/app/Database/Migrations/2026-12-10-220100_CreerAgenda.php` |
| Logique métier | CodeIgniter 4 (PHP 8.2) | `backend/app/Libraries/Agenda/` |
| API REST | Contrôleur CodeIgniter | `backend/app/Controllers/Api/Agenda.php` + bloc `// Agenda` de `app/Config/Routes.php` |
| Interface | React 19 + Vite (PWA) | `frontend/src/paiements-agenda/Agenda.jsx` (onglet « Agenda » dans `frontend/src/parties.js`) |

```
React (POST /api/evenements) → Contrôleur Agenda → Façade GestionAgenda → ServiceAgenda
   → VerificateurAgenda (règles) → DepotAgenda (MySQL)
```

---

## 2. Modèle de données

```
adherents, groupes, groupe_membres, vue_adherents   socle commun (voir docs/BASE-DE-DONNEES.md)

evenements (id, titre, type ENUM('entrainement','match','reunion','convivial'), couleur NULL,
            debut, fin (> debut), visibilite ENUM('public','prive','groupe'), groupe_id NULL → groupes,
            modalite ENUM('presentiel','distanciel'), adresse NULL, lien_visio NULL,
            est_annule BOOLEAN, cree_par → adherents)
```

| Qui regarde | Ce qu'il voit |
|---|---|
| Partie publique (`public=1`) | Événements publics, **sans lien de visio** |
| Adhérent·e | Publics, privés, et les événements des groupes dont il ou elle est membre |
| Bureau | Tout |

- Un événement annulé n'est pas supprimé : il reste affiché, barré, et ne peut plus être modifié.
- `couleur` vide = couleur du type. Couleurs permises : `VerificateurAgenda::COULEURS`.
- Présentiel : adresse obligatoire. Distanciel : lien `http(s)://` obligatoire.

Données de démo (seeder `DemoAgenda`, après `DemoSocle`, relançable) : 10 événements datés à partir de la semaine en cours (entraînements Seniors et U15, réunion du bureau en visio, match public, un entraînement annulé…).

---

## 3. Façade `GestionAgenda`

| Méthode | Rôle | Retour |
|---|---|---|
| `getEvenements(int $idAdherent, string $debut, string $fin, bool $public)` | EX-AG-01 : événements qui commencent entre deux dates `AAAA-MM-JJ` | lignes d'`evenements` + `groupe` (nom) |
| `getGroupes()` | Groupes du socle pour le formulaire | `[{ id, nom, type }]` |
| `creerEvenement(int $idAuteur, string $titre, string $type, string $couleur, string $debut, string $fin, string $visibilite, ?int $idGroupe, string $modalite, string $adresse, string $lienVisio)` | EX-AG-02 (bureau) | `['erreurs' => Erreur[], 'id' => int\|null]` |
| `modifierEvenement(int $idAuteur, int $idEvenement, …mêmes champs)` | EX-AG-02 (bureau) | `Erreur[]` |
| `annulerEvenement(int $idAuteur, int $idEvenement)` | EX-AG-02 (bureau) | `Erreur[]` |

Dates de début et de fin : `AAAA-MM-JJTHH:MM` (champ HTML `datetime-local`) ou `AAAA-MM-JJ HH:MM`.

| `TypeErreur` | Quand |
|---|---|
| `PAS_BUREAU` | L'auteur n'est pas au bureau |
| `EVENEMENT_INCONNU`, `EVENEMENT_ANNULE` | Événement absent, ou déjà annulé |
| `TITRE_INVALIDE`, `TYPE_INVALIDE`, `COULEUR_INVALIDE` | Champ vide ou hors liste |
| `DEBUT_INVALIDE`, `FIN_INVALIDE` | Date absente ou inexistante, fin avant le début |
| `VISIBILITE_INVALIDE`, `GROUPE_INVALIDE` | Visibilité hors liste, groupe manquant pour un événement de groupe |
| `MODALITE_INVALIDE`, `ADRESSE_MANQUANTE`, `LIEN_VISIO_INVALIDE` | Lieu incomplet |
| `ECHEC_ENREGISTREMENT` | Erreur de la base |

`ContexteErreur` : `CREATION`, `MODIFICATION`, `ANNULATION`.

---

## 4. API REST

Connexion simulée : en-tête `X-Adherent-Id` ; sans en-tête, c'est Marc (1, bureau). Réponse des actions : `200 { ok: true, erreurs: [] }` ou `403 { ok: false, erreurs: [...] }`.

| Méthode | Route | Corps / réponse |
|---|---|---|
| GET | `/api/evenements?debut=AAAA-MM-JJ&fin=AAAA-MM-JJ[&public=1]` | liste (par défaut : le mois en cours) |
| GET | `/api/agenda/groupes` | groupes |
| POST | `/api/evenements` | `{ titre, type, couleur, debut, fin, visibilite, groupe_id, modalite, adresse, lien_visio }` → `{ ok, erreurs, id }` |
| PUT | `/api/evenements/{id}` | même corps |
| PATCH | `/api/evenements/{id}/annuler` | |
