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

## Prérequis

- [Git](https://git-scm.com/)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (lancé avant les commandes ci-dessous)

PHP, Composer, Node et MySQL n'ont **pas** besoin d'être installés sur votre PC : tout tourne dans Docker.

## Premier lancement

```bash
git clone https://github.com/RayL4D/MyFitamine.git
cd MyFitamine

# Fichiers de configuration locaux (à remplir, voir les commentaires dedans)
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env.local
# Sous PowerShell : Copy-Item backend\.env.example backend\.env  (idem pour le frontend)

docker compose up -d --build
docker compose exec backend php spark migrate --all
docker compose exec backend php spark db:seed DemoMessagerie   # données de démo de la messagerie
```

Le premier lancement prend quelques minutes (téléchargement des images, `composer install`, `npm install`).

| Service | Adresse |
|---|---|
| Application | http://localhost:5173 |
| API | http://localhost:8080/api |
| phpMyAdmin | http://localhost:8081 (myfitamine / myfitamine) |
| MySQL depuis le PC | `localhost:3307` |

> Si un port est déjà pris, arrêtez ce qui l'utilise (`php spark serve`, `npm run dev` lancé hors Docker, Apache de WAMP…).

## Commandes utiles

```bash
docker compose up -d                 # démarrer
docker compose down                  # arrêter (les données restent)
docker compose down -v               # arrêter ET effacer la base
docker compose logs -f backend       # voir les logs (backend, frontend, db)
docker compose exec backend php spark migrate --all          # appliquer les migrations
docker compose exec backend php spark migrate:refresh        # tout recréer
docker compose exec backend php spark db:seed <Seeder>       # données de démo d'une partie
docker compose exec backend composer require <paquet>        # ajouter une librairie PHP
docker compose exec frontend npm install <paquet>            # ajouter une librairie JS
```

Après un `git pull` qui ajoute des librairies : `docker compose exec backend composer install` et `docker compose restart frontend`.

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
  INTERFACE-<PARTIE>.md          ce que la partie expose aux autres
```

| Partie | Responsable | Branche | Documentation |
|---|---|---|---|
| Messagerie | Rayan LADRAIT | `feat/RL_Messagerie_0001` | [docs/INTERFACE-MESSAGERIE.md](docs/INTERFACE-MESSAGERIE.md) |

Pour contribuer ou intégrer une partie déjà commencée : [docs/CONTRIBUER.md](docs/CONTRIBUER.md).
Librairies utilisées et justification : registre des librairies (Google Docs du groupe).
