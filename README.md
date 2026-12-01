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
| Anonyme | aucune | lecture : modes, rangs, matchs, joueurs, classements |
| Membre | `POST /api/auth/code {"code": "..."}` | créer/modifier des joueurs, saisir des matchs, changer un avatar |
| Admin | `POST /api/auth/login {"username": "...", "password": "..."}` | tout : modes, rangs, règlements, codes, correction et suppression |

Le jeton s'envoie dans `Authorization: Bearer <jeton>`. Désactiver un code déconnecte immédiatement les appareils qui l'utilisent.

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

### Première installation sur le VPS

1. DNS : un enregistrement `A` `babyfoot` vers l'IP du VPS.
2. Créer la branche de déploiement dans les deux dépôts : `git push origin main:prod`.
3. Sur le VPS, cloner les deux dépôts côte à côte (dépôts privés : clé de déploiement en lecture) :

```bash
sudo mkdir -p /opt/apps/babyfoot && sudo chown "$USER" /opt/apps/babyfoot
cd /opt/apps/babyfoot
git clone -b prod https://github.com/tom512000/babyfoot-api.git
git clone -b prod https://github.com/tom512000/babyfoot-frontend.git
cd babyfoot-api
sh docker/generate-secrets.sh
cp .env.production.example .env.production
docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build --wait
docker compose -f docker-compose.prod.yml --env-file .env.production exec php php bin/console app:setup
```

`app:setup` affiche une seule fois le mot de passe du premier admin et le premier code d'accès. Avec `make` installé : `make prod-deploy`, `make prod-setup`, `make prod-admin name=…`, `make prod-access-code label=…`.

4. Brancher le sous-domaine sur le reverse proxy TLS du VPS. Par défaut, `web` n'écoute qu'en HTTP sur `127.0.0.1:8095`.

Caddy :

```caddyfile
babyfoot.tomsikora.dev {
	reverse_proxy 127.0.0.1:8095
}
```

nginx, puis `sudo certbot --nginx -d babyfoot.tomsikora.dev` :

```nginx
server {
    listen 80;
    server_name babyfoot.tomsikora.dev;
    client_max_body_size 4m;

    location / {
        proxy_pass http://127.0.0.1:8095;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $remote_addr;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

Si rien d'autre n'occupe les ports 80/443, Caddy peut faire le TLS lui-même : `SITE_ADDRESS=babyfoot.tomsikora.dev`, `HTTP_BIND=80`, `HTTPS_BIND=443` dans `.env.production`.

### Déployer

```bash
git push origin main:prod
```

Dans l'un ou l'autre dépôt. GitHub Actions (`.github/workflows/deploy-prod.yml`) se connecte en SSH au VPS, aligne le dépôt sur `origin/prod` et reconstruit les images : toute la stack depuis l'API, seulement `web` depuis le front. À configurer une fois dans chaque dépôt, environnement `production` : secrets `VPS_SSH_KEY` (clé privée sans passphrase) et `VPS_KNOWN_HOSTS` (`ssh-keyscan vps-93991c4a.vps.ovh.net`).

`git reset --hard` ne touche ni `.env.production` ni `docker/secrets/`, qui ne sont pas versionnés.

### À ne pas perdre

- `docker/secrets/` : à sauvegarder hors du VPS. Changer `app_secret` invalide tous les codes d'accès, perdre `db_password` coupe l'accès à la base. Les fichiers sont en `644` dans un dossier en `700` : lisibles par PostgreSQL et PHP-FPM dans les conteneurs, pas par les autres comptes de la machine.
- Volumes `pgdata`, `uploads`, `jwt` (sans les clés, tous les appareils sont déconnectés) et `backups`.

### Sauvegardes

`BACKUP_PATH` dans `.env.production` doit pointer vers un dossier synchronisé hors de la machine. Restaurer :

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production stop php api
docker compose -f docker-compose.prod.yml --env-file .env.production run --rm backup restore.sh /backups/babyfoot-….dump
docker compose -f docker-compose.prod.yml --env-file .env.production run --rm --user root backup restore.sh /backups/uploads-….tar.gz
docker compose -f docker-compose.prod.yml --env-file .env.production up -d
```

### Adresse des visiteurs

Les limites de tentatives de connexion comptent par adresse IP. Derrière les proxys, Symfony croit `X-Forwarded-For` venant des réseaux privés (`TRUSTED_PROXIES=private_ranges`), et Caddy n'accepte cet en-tête que d'un proxy privé : sans ça, tous les visiteurs partageraient une seule limite.
