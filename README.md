# MyFitamine

Application de gestion d'une association sportive (web + mobile en PWA).
Projet IDL M1 Informatique, UBO Brest, groupe **Fitamine** (encadrant : J.-P. Babau).

| Couche | Technologie | Dossier |
|---|---|---|
| Backend / API REST | CodeIgniter 4 (PHP 8.2) | `backend/` |
| Frontend | React 19 + Vite, PWA | `frontend/` |
| Base de données | MySQL 8 | conteneur `db` |
| Environnement | Docker Compose | `docker-compose.yml` |
| Documentation | Markdown | `docs/` |

## Branches

| Branche | Rôle |
|---|---|
| `master` | Version stable et validée. On n'y pousse jamais directement. |
| `alpha` | Intégration : on y fusionne les parties pour les vérifier ensemble avant `master`. |
| `feat/<Initiales>_<Partie>_<numéro>` | Travail d'une personne sur sa partie, ex. `feat/RL_Messagerie_0001`. |

Chemin d'une modification : `feat/...` → Pull Request vers `alpha` → vérification → Pull Request `alpha` → `master`.

## Installation : deux possibilités

| | Avec Docker | Sans Docker |
|---|---|---|
| Pour qui | La machine des démonstrations et des vérifications sur `alpha` | Le développement de chaque partie |
| À installer | Git, Docker Desktop | Git, PHP 8.2, Composer, Node LTS, MySQL (WAMP ou XAMPP) |
| Base de données | Conteneur `db` (créé automatiquement) | Votre MySQL local, base `myfitamine` à créer |

Dans les deux cas, on commence par :

```bash
git clone https://github.com/RayL4D/MyFitamine.git
cd MyFitamine

# Fichiers de configuration locaux (à remplir, voir les commentaires dedans)
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env.local
# Sous PowerShell : Copy-Item backend\.env.example backend\.env  (idem pour le frontend)
```

### Sans Docker

Prérequis :

- **PHP 8.2** avec les extensions `intl`, `mysqli`, `curl`, `mbstring`, `zip` (tableur Excel des paiements) (sous WAMP : clic sur l'icône → PHP → Extensions PHP). Vérifier avec `php -v` et `php -m`.
- **Composer** (`composer -V`), **Node LTS** (`node -v`).
- **MySQL** démarré, avec une base vide `myfitamine` (à créer dans phpMyAdmin).
- `backend/.env` : garder les valeurs par défaut (`localhost`, `root`, mot de passe vide), ou les adapter à votre MySQL.

Lancement, dans deux terminaux :

```bash
# Terminal 1 : API sur http://localhost:8080
cd backend
composer install
php spark migrate --all
php spark db:seed DemoSocle        # personnes et groupes de démo communs
php spark db:seed DemoMessagerie   # données de démo de la messagerie
php spark db:seed DemoSondages     # sondages de la messagerie (après DemoMessagerie)
php spark db:seed DemoVote         # données de démo des votes
php spark db:seed DemoPaiements    # tarifs, cotisations et paiements de démo
php spark db:seed DemoAgenda       # événements de démo (semaine en cours et suivantes)
php spark serve

# Terminal 2 : application sur http://localhost:5173
cd frontend
npm install
npm run dev
```

Le frontend envoie automatiquement les appels `/api` vers `localhost:8080`, rien d'autre à régler.

> Erreur SSL (cURL error 60) lors d'un appel vers un service externe : téléchargez https://curl.se/ca/cacert.pem et indiquez son chemin dans le `php.ini` utilisé par `php --ini` (`curl.cainfo` et `openssl.cafile`).

### Avec Docker

Prérequis : [Docker Desktop](https://www.docker.com/products/docker-desktop/), lancé avant les commandes. Sous Windows, WSL 2 et la virtualisation doivent être activés, et il faut 10 à 15 Go libres.

Dans `backend/.env`, mettre : `hostname = db`, `username = myfitamine`, `password = myfitamine`. Puis :

```bash
docker compose up -d --build
docker compose exec backend php spark migrate --all
docker compose exec backend php spark db:seed DemoSocle
docker compose exec backend php spark db:seed DemoMessagerie   # données de démo de la messagerie
docker compose exec backend php spark db:seed DemoSondages     # sondages de la messagerie
docker compose exec backend php spark db:seed DemoVote         # données de démo des votes
docker compose exec backend php spark db:seed DemoPaiements    # données de démo des paiements
docker compose exec backend php spark db:seed DemoAgenda       # données de démo de l'agenda
php spark db:seed DemoPaiements    # tarifs, cotisations et paiements de démo
php spark db:seed DemoAgenda       # événements de démo (semaine en cours et suivantes)
```

Le premier lancement prend quelques minutes (téléchargement des images, `composer install`, `npm install`).

| Service | Adresse |
|---|---|
| Application | http://localhost:5173 |
| API | http://localhost:8080/api |
| phpMyAdmin | http://localhost:8081 (myfitamine / myfitamine) |
| MySQL depuis le PC | `localhost:3307` |

> Si un port est déjà pris, arrêtez ce qui l'utilise (`php spark serve`, `npm run dev` lancé hors Docker, Apache de WAMP…).

> **Référence** : en cas de différence de comportement, c'est la version Docker (machine de démonstration) qui fait foi.

## Commandes utiles (Docker)

Sans Docker, mêmes commandes sans le préfixe `docker compose exec backend` / `frontend`, lancées dans le dossier `backend/` ou `frontend/`.


```bash
docker compose up -d                 # démarrer (ajouter --build seulement si le Dockerfile a changé)
docker compose stop                  # mettre en pause (redémarrage rapide avec docker compose start)
docker compose down                  # arrêter (les données restent)
docker compose down -v               # arrêter ET effacer la base
docker compose logs -f backend       # voir les logs (backend, frontend, db)
docker compose exec backend php spark migrate --all          # appliquer les migrations
docker compose exec backend php spark migrate:refresh        # tout recréer
docker compose exec backend php spark db:seed <Seeder>       # données de démo d'une partie
docker compose exec backend composer require <paquet>        # ajouter une librairie PHP
docker compose exec backend php spark push:cles               # générer les clés des notifications push (à copier dans backend/.env)
docker compose exec frontend npm install <paquet>            # ajouter une librairie JS
```

Après un `git pull` qui ajoute des librairies : `docker compose exec backend composer install` et `docker compose restart frontend`.

Avec Docker, les librairies PHP (`vendor/`) sont dans un volume Docker pour aller plus vite : le dossier `backend/vendor` de votre disque n'est pas utilisé par l'application.

## Organisation du code

Chaque partie du projet a ses propres dossiers, pour limiter les conflits :

```
backend/app/
  Libraries/<Partie>/            façade Gestion<Partie> + classes internes
  Controllers/Api/<Partie>.php   contrôleur REST
  Database/Migrations/           migrations de la partie (préfixe de date)
  Database/Seeds/Demo<Partie>.php
  Config/Routes.php              un bloc commenté par partie dans le groupe « api »
frontend/src/
  App.jsx                        coque commune (barre + onglets) : ne pas modifier
  parties.js                     une ligne par partie intégrée
  <partie>/                      composants, styles et appels API de la partie
docs/
  BASE-DE-DONNEES.md             socle commun (adhérents, groupes), conventions, tables de chaque partie
  INTERFACE-<PARTIE>.md          ce que la partie expose aux autres
```

| Partie | Responsable | Branche | Documentation |
|---|---|---|---|
| Messagerie | Rayan LADRAIT | `feat/RL_Messagerie_0001` | [docs/INTERFACE-MESSAGERIE.md](docs/INTERFACE-MESSAGERIE.md) |
| Sondages (dans la messagerie) | François SINER | `feat/FS_Sondages_0001` | [docs/INTERFACE-SONDAGES.md](docs/INTERFACE-SONDAGES.md) |
| Vote | François SINER | `feat/FS_Vote_0001` | [docs/INTERFACE-VOTE.md](docs/INTERFACE-VOTE.md) |
| Paiements | Kevin SIMON | `feat/KS_PaiementsAgenda_0001` | [docs/INTERFACE-PAIEMENTS.md](docs/INTERFACE-PAIEMENTS.md) |
| Agenda | Kevin SIMON | `feat/KS_PaiementsAgenda_0001` | [docs/INTERFACE-AGENDA.md](docs/INTERFACE-AGENDA.md) |
| Documents | Matis BENASSE | `feat/MB_Documents_0002` | [docs/INTERFACE-DOCUMENTS.md](docs/INTERFACE-DOCUMENTS.md) |

Pour contribuer ou intégrer une partie déjà commencée : [docs/CONTRIBUER.md](docs/CONTRIBUER.md).
Librairies utilisées et justification : registre des librairies (Google Docs du groupe).
