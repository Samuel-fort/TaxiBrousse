# TaxiBrousse

Application de gestion des passagers, lignes, départs et réservations d’une coopérative de taxi-brousse.

## Prérequis

- PHP 7.4 ou plus récent avec PDO SQLite
- Composer
- Git

## Installation

Depuis le dossier `TaxiBrousse` :

```bash
composer install
php database/init.php
php database/migrate.php
```

`database/init.php` recrée la base SQLite locale à partir du schéma et des données de démonstration. Ne l’exécutez pas sur une base contenant des données à conserver. `database/migrate.php` applique les migrations sans réinitialiser les données.

## Lancement

Depuis le dossier `TaxiBrousse` :

```bash
php -S localhost:8000 -t public
```

Ouvrir [http://localhost:8000](http://localhost:8000).

## Comptes de démonstration

Mot de passe des comptes : `Demo12345!`

| Adresse e-mail | Rôle |
|---|---|
| `user@demo.mg` | Utilisateur |
| `manager@demo.mg` | Gestionnaire |
| `admin@demo.mg` | Administrateur |

## Documentation

- [Droits d’accès](docs/droits.md)
- [Modèle de données](docs/modele-donnees.md)
- [Maquettes](docs/maquettes.md)
- [Revue de sécurité](docs/revue-securite.md)
- [Note de recherche](docs/note-recherche.md)

## Branches et commits

Une branche dédiée est utilisée par étape, au format `etape-<numero>-<sujet>`. Les messages de commit commencent par `feat:`, `fix:`, `docs:` ou `chore:`.
