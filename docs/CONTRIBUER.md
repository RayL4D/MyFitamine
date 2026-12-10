# Contribuer au projet MyFitamine

## 1. Branches et règles du dépôt

| Branche | Rôle | Qui y pousse ? |
|---|---|---|
| `master` | Version stable, validée par le groupe | Personne directement : uniquement par Pull Request depuis `alpha` |
| `alpha` | Intégration et vérifications avant `master` | Uniquement par Pull Request depuis une branche `feat/...` |
| `feat/<Initiales>_<Partie>_<numéro>` | Travail d'une personne sur sa partie | Son auteur·rice |

- Nom des branches de travail : `feat/` + initiales + partie + numéro sur 4 chiffres, ex. `feat/RL_Messagerie_0001`. Nouvelle fonctionnalité de la même partie : on incrémente (`_0002`).
- Une Pull Request est relue par au moins une autre personne avant d'être fusionnée.
- Jamais de secrets sur GitHub : `backend/.env` et `frontend/.env.local` restent sur votre PC.
- Messages de commit en français, au présent : `Votes : ajoute le dépouillement`.

## 2. Conventions de code (cours de J.-P. Babau)

- Une **façade** par partie, nommée `Gestion<Partie>` (ex. `GestionMessagerie`), seul point d'entrée.
- Tout est nommé **en français**.
- Pas de `for` ni de `if` dans la façade : la logique va dans des classes internes.
- Les méthodes prennent des **identifiants** en paramètres.
- Pas d'exception : on renvoie une **liste d'erreurs** (classe `Erreur` + enums `TypeErreur` et `ContexteErreur`). Liste vide = succès. L'API répond `200` si tout va bien, `403` avec `{ ok: false, erreurs: [...] }` sinon.

Exemple complet : la partie Messagerie, branche `feat/RL_Messagerie_0001` (`backend/app/Libraries/Messagerie/` et `docs/INTERFACE-MESSAGERIE.md`).

## 3. Intégrer ce que vous avez déjà commencé

Vous avez déjà du code dans votre propre projet ? Voici comment le ramener dans le dépôt commun sans écraser celui des autres.

### Étape 1 : récupérer le dépôt et lancer le projet

Suivez « Installation » dans le [README](../README.md), avec ou sans Docker. Vérifiez que l'application s'ouvre sur http://localhost:5173.

### Étape 2 : créer votre branche à partir d'`alpha`

```bash
git checkout alpha
git pull
git checkout -b feat/<Initiales>_<Partie>_0001
```

### Étape 3 : recopier **uniquement vos fichiers**

Ne copiez pas tout votre ancien projet par-dessus le dépôt : seulement ce que vous avez écrit.

| Votre fichier | Va dans |
|---|---|
| Façade et classes métier | `backend/app/Libraries/<Partie>/` (namespace `App\Libraries\<Partie>`) |
| Contrôleur | `backend/app/Controllers/Api/<Partie>.php` (namespace `App\Controllers\Api`) |
| Migration(s) | `backend/app/Database/Migrations/` (gardez le préfixe de date du nom de fichier) |
| Seeder de démo | `backend/app/Database/Seeds/Demo<Partie>.php` |
| Composants React, styles | `frontend/src/<partie>/` (composant principal : `<Partie>.jsx`) |
| Appels API côté React | `frontend/src/<partie>/api.js` |
| Documentation | `docs/INTERFACE-<PARTIE>.md` |

À ne **jamais** recopier : `vendor/`, `node_modules/`, `.env`, `writable/`, les fichiers de configuration de CodeIgniter (`app/Config/App.php`, `Database.php`…).

Fichiers **partagés** : on les modifie en ajoutant, jamais en remplaçant.

- `backend/app/Config/Routes.php` : ajoutez votre bloc dans le groupe `api`, sous un commentaire `// <Partie>`.
- `frontend/src/parties.js` : ajoutez l'import de votre composant principal et une ligne dans `PARTIES`. Votre partie apparaît alors comme un onglet. Ne modifiez pas `App.jsx`.
- `backend/composer.json` et `frontend/package.json` : n'ajoutez pas les lignes à la main ; installez la librairie par Docker (`composer require …` / `npm install …`, voir le README), le fichier se met à jour tout seul.
- Couleurs : utilisez les variables de la charte définies dans `frontend/src/App.css` (`var(--bleu-fort)`…).

### Étape 4 : tables partagées

Lisez d'abord [BASE-DE-DONNEES.md](BASE-DE-DONNEES.md) : conventions de nommage, socle commun et ce que votre partie doit adapter.

- Les tables **`adherents`**, **`groupes`** et **`groupe_membres`** font partie du socle commun : les autres parties s'y relient par une clé étrangère (`adherents.id`, `groupes.id`), sans les recréer.
- Vos données de démo réutilisent les personnes et groupes de `DemoSocle` (identifiants fixes).
- Pour une table d'une autre partie, utilisez une clé étrangère vers son `id`, et ne modifiez pas sa migration.
- Une modification de table existante = **une nouvelle migration**, jamais une migration déjà partagée qu'on réécrit.

### Étape 5 : tester chez vous

```bash
# Sans Docker (dans backend/)
php spark migrate --all
php spark db:seed Demo<Partie>

# Avec Docker
docker compose exec backend php spark migrate --all
docker compose exec backend php spark db:seed Demo<Partie>
```

Testez votre API (Postman) et votre écran, puis vérifiez que les autres parties marchent toujours. La vérification finale sur `alpha` est faite sous Docker, sur la machine des démonstrations.

### Étape 6 : envoyer et ouvrir une Pull Request vers `alpha`

```bash
git status            # vérifiez qu'aucun .env, vendor/ ou node_modules/ n'apparaît
git add .
git commit -m "<Partie> : intégration de la partie dans le dépôt commun"
git push -u origin feat/<Initiales>_<Partie>_0001
```

Sur GitHub : **Compare & pull request**, base **`alpha`** (pas `master`), décrivez ce que fait votre partie, demandez une relecture.

Quand plusieurs parties ont été vérifiées ensemble sur `alpha`, le groupe ouvre une Pull Request `alpha` → `master`.

### En cas de conflit

Si GitHub indique un conflit (souvent dans `Routes.php` ou `parties.js`) :

```bash
git checkout feat/<votre-branche>
git pull origin alpha
# ouvrez le fichier en conflit dans VS Code, gardez les deux blocs, enregistrez
git add .
git commit -m "Résout le conflit avec alpha"
git push
```

## 4. Mettre son travail à jour

Chaque jour avant de coder :

```bash
git checkout alpha && git pull
git checkout feat/<votre-branche> && git merge alpha
cd backend && composer install && php spark migrate --all
# (avec Docker : docker compose exec backend composer install, puis … php spark migrate --all)
```
