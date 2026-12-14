# Babyfoot API

API Symfony 7.4 / API Platform 4 : joueurs, matchs, classements et rangs.

## Installation

Prérequis : Docker et `make`.

```bash
make install
```

Cette commande :

1. génère les secrets dans `docker/secrets/` (non versionnés) ;
2. construit et démarre les conteneurs (migrations et clés JWT au démarrage) ;
3. crée les modes, les rangs, un premier admin et un premier code d'accès, puis affiche leurs identifiants.

L'API est servie sur http://localhost:8000/api.

## Personnalisation

| Quoi | Où |
|---|---|
| Ports, origine du front autorisée, durée de connexion membre | `.env` |
| Modes de jeu et rangs créés à l'installation | `config/install.yaml` |
| Secrets (APP_SECRET, mot de passe BDD, passphrase JWT) | `docker/secrets/` |

Changer `APP_SECRET` invalide tous les codes d'accès existants.

## Accès

| Rôle | Connexion | Droits |
|---|---|---|
| Anonyme | aucune | lecture : modes, rangs, matchs, joueurs, classements, tournois |
| Membre | `POST /api/auth/code {"code": "..."}` | créer/modifier des joueurs, saisir des matchs et des manches de tournoi, changer un avatar |
| Admin | `POST /api/auth/login {"username": "...", "password": "..."}` | tout : modes, rangs, règlements, codes, tournois, correction et suppression |

Le jeton s'envoie dans `Authorization: Bearer <jeton>`. Désactiver un code déconnecte immédiatement les appareils qui l'utilisent.

## Tournois

Formats disponibles : élimination directe (exempts tirés au sort, petite finale en option), championnat, et poules + phase finale (poules en serpentin, qualifiés croisés : 1er A contre 2e B, places de phase finale remplies dès qu'une poule est terminée)., et double élimination (tableau principal, tableau des perdants où une deuxième défaite élimine, grande finale en une rencontre ; au moins 3 équipes). Équipes en têtes de série (points actuels), en tirage au sort, ou formées au hasard parmi des participants. Rencontres en 1, 3 ou 5 manches. `countsForRanking: false` fait un tournoi amical, sans effet sur les points.

| Étape | Requête |
|---|---|
| Créer (admin) | `POST /api/tournaments {"name", "mode", "format", "teamFormation", "bestOf", "thirdPlaceMatch", "countsForRanking"}`, plus `"groupCount", "qualifiersPerGroup"` pour les poules |
| Équipes (admin, brouillon) | `POST /api/tournament_teams {"tournament", "players": [...]}`, ou `PATCH /api/tournaments/{id} {"participants": [...]}` en formation au hasard |
| Tirer les équipes (admin, brouillon, équipes au hasard) | `POST /api/tournaments/{id}/draw` : refaisable ; le lancement garde le dernier tirage, effacé si les participants changent |
| Lancer (admin) | `POST /api/tournaments/{id}/start` |
| Tableau | `GET /api/tournaments/{id}/bracket` : équipes, rencontres, manches, classement |
| Saisir une manche (membre) | `POST /api/tournament_matches/{id}/games {"winner": "a"\|"b", "scoreWinners", "scoreLosers"}` |
| Annuler une rencontre (admin) | `POST /api/tournament_matches/{id}/reset` |

Une manche se corrige par `PATCH /api/game_matches/{id}` (admin), sauf si la correction change le qualifié d'une rencontre dont la suite a déjà été jouée : annuler d'abord la suite.

## Commandes utiles

```bash
make help                         # toutes les commandes
make admin name=alice             # nouvel admin
make access-code label="Bureau"   # nouveau code d'accès
make fixtures                     # données de démo (admin / admin-babyfoot, code BABYFOOT)
make tests                        # tests
```

## Mise en production

Une seule origine : le service `web` (Caddy) sert le front construit depuis `../babyfoot-frontend` et relaie `/api`, `/uploads` et `/bundles` vers l'API. Aucun CORS à régler, et seul `web` publie un port.

| Service | Rôle |
|---|---|
| `web` | Caddy : front, relais vers l'API, en-têtes de sécurité, TLS si la machine lui est dédiée |
| `api` | nginx devant PHP-FPM (même configuration qu'en dev) |
| `php` | Symfony en `prod` ; migrations, clés JWT et recalcul des stats au démarrage |
| `db` | PostgreSQL, aucun port publié |
| `backup` | dump de la base et archive des images toutes les 24 h, relus avant d'être gardés (14 conservés) |

### Installation sur le VPS

Le VPS (`vps-93991c4a.vps.ovh.net`) a un Caddy système sur les ports 80/443 qui sert les sous-domaines de `tomsikora.dev`. Babyfoot y est installé à part, et Docker s'y lance avec `sudo` :

```
/opt/apps/babyfoot/
├── .ssh/               clés de déploiement en lecture seule (api_deploy, front_deploy) et known_hosts GitHub
├── babyfoot-api/       branche prod, .env.production, docker/secrets/
└── babyfoot-frontend/  branche prod
```

1. DNS (Cloudflare) : `A babyfoot → 51.255.35.230`, en « Proxied » comme les autres sous-domaines. Le bloc Caddy de l'étape 4 rend à l'API l'adresse réelle du visiteur.
2. Code : chaque dépôt suit `origin/prod` avec sa propre clé, à déclarer dans GitHub → Settings → Deploy keys (lecture seule) :

```bash
git -C babyfoot-api config core.sshCommand "ssh -i /opt/apps/babyfoot/.ssh/api_deploy -o IdentitiesOnly=yes -o UserKnownHostsFile=/opt/apps/babyfoot/.ssh/known_hosts"
```

3. Stack :

```bash
cd /opt/apps/babyfoot/babyfoot-api
sh docker/generate-secrets.sh
cp .env.production.example .env.production
sudo install -d -o 70 -g 70 -m 700 /var/backups/babyfoot
sudo docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build --wait
sudo docker compose -f docker-compose.prod.yml --env-file .env.production exec php php bin/console app:setup
```

`app:setup` affiche une seule fois le mot de passe du premier admin et le premier code d'accès. Ensuite : `app:admin:create <nom>` et `app:access-code:create "<libellé>"` (ou `make prod-*` sur une machine où l'utilisateur est dans le groupe `docker`).

4. Caddy système : `web` n'écoute qu'en HTTP sur `127.0.0.1:8095`. Bloc ajouté à `/etc/caddy/Caddyfile`, puis `sudo caddy validate --config /etc/caddy/Caddyfile && sudo systemctl reload caddy` :

```caddyfile
babyfoot.tomsikora.dev {
	@cloudflare remote_ip 173.245.48.0/20 103.21.244.0/22 … 2c0f:f248::/32

	handle @cloudflare {
		reverse_proxy 127.0.0.1:8095 {
			header_up X-Forwarded-For {http.request.header.CF-Connecting-IP}
		}
	}

	handle {
		reverse_proxy 127.0.0.1:8095
	}

	header -Server
}
```

Derrière Cloudflare, Caddy ne voit que l'adresse de Cloudflare : l'adresse du visiteur est reprise de `CF-Connecting-IP`, uniquement pour les requêtes venant des plages de Cloudflare (liste complète sur https://www.cloudflare.com/ips, à reporter si elle change). Une requête envoyée directement au serveur avec cet en-tête falsifié garde sa propre adresse.

Sur une machine sans autre site, Caddy peut faire le TLS lui-même : `SITE_ADDRESS=babyfoot.tomsikora.dev`, `HTTP_BIND=80`, `HTTPS_BIND=443` dans `.env.production`.

### Déployer

```bash
git push origin main:prod
```

Dans l'un ou l'autre dépôt. Le workflow `.github/workflows/deploy-prod.yml` ouvre une session SSH avec la clé `github-actions-babyfoot`, qui ne peut lancer qu'une commande, fixée dans `~/.ssh/authorized_keys` du VPS :

```
restrict,command="sudo /usr/local/bin/deploy-babyfoot" ssh-ed25519 AAAA… github-actions-babyfoot
```

Ce script (`docker/deploy-babyfoot.sh`) aligne les deux dépôts sur `origin/prod` et reconstruit la stack. Ce qui tourne en root ne dépend donc pas du contenu du dépôt : après une modification du script, le réinstaller à la main avec `sudo install -m 755 docker/deploy-babyfoot.sh /usr/local/bin/deploy-babyfoot`.

Secrets GitHub, environnement `production`, dans les deux dépôts : `VPS_SSH_KEY` (clé privée `github-actions-babyfoot`) et `VPS_KNOWN_HOSTS` (`ssh-keyscan vps-93991c4a.vps.ovh.net`).

`git reset --hard` ne touche ni `.env.production` ni `docker/secrets/`, qui ne sont pas versionnés.

### À ne pas perdre

- `docker/secrets/` : à sauvegarder hors du VPS. Changer `app_secret` invalide tous les codes d'accès, perdre `db_password` coupe l'accès à la base. Les fichiers sont en `644` dans un dossier en `700` : lisibles par PostgreSQL et PHP-FPM dans les conteneurs, pas par les autres comptes de la machine.
- Volumes `pgdata`, `uploads`, `jwt` (sans les clés, tous les appareils sont déconnectés) et `backups`.

### Sauvegardes

`BACKUP_PATH` dans `.env.production` doit pointer vers un dossier synchronisé hors de la machine. Restaurer :

```bash
sudo docker compose -f docker-compose.prod.yml --env-file .env.production stop php api
sudo docker compose -f docker-compose.prod.yml --env-file .env.production run --rm backup restore.sh /backups/babyfoot-….dump
sudo docker compose -f docker-compose.prod.yml --env-file .env.production run --rm --user root backup restore.sh /backups/uploads-….tar.gz
sudo docker compose -f docker-compose.prod.yml --env-file .env.production up -d
```

### Adresse des visiteurs

Les limites de tentatives de connexion comptent par adresse IP. Derrière les proxys, Symfony croit `X-Forwarded-For` venant des réseaux privés (`TRUSTED_PROXIES=private_ranges`), et Caddy n'accepte cet en-tête que d'un proxy privé : sans ça, tous les visiteurs partageraient une seule limite.
