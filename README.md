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
