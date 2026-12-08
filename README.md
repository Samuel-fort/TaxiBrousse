<<<<<<< HEAD
# TaxiBrousse

Application de gestion d’une coopérative de taxi-brousse.

## Prérequis

- PHP 7.4 ou plus récent
- Extensions PHP PDO et PDO SQLite
- Composer
- Git

## Installation

À la racine du dépôt, installer les dépendances :
=======
# Gestion d'une coopérative de taxi-brousse

Application de gestion des passagers, des lignes, des départs et des réservations d'une coopérative.

## Prérequis

- PHP 7.4 ou une version plus récente, avec PDO SQLite activé
- Composer
- La commande `sqlite3` pour créer la base de données

## Installation

Depuis le dossier `TaxiBrousse`, installer les dépendances PHP :
>>>>>>> 51c1358 (feat: schéma SQLite)

```bash
composer install
```
<<<<<<< HEAD

## Lancement

Démarrer le serveur PHP intégré depuis la racine du projet :
=======

Créer la base de données à partir du schéma :

```bash
sqlite3 database/taxibrousse.sqlite < database/schema.sql
```

## Lancement

Depuis le dossier `TaxiBrousse`, lancer le serveur PHP :
>>>>>>> 51c1358 (feat: schéma SQLite)

```bash
php -S localhost:8000 -t public
```

<<<<<<< HEAD
Ouvrir ensuite [http://localhost:8000](http://localhost:8000).

## Branches

Créer une branche dédiée à chaque étape de travail, à partir de la branche principale. Utiliser le format `etape/<numero>-<sujet>`, par exemple `etape/01-authentification`. Une branche ne doit contenir que les changements de son étape.

## Format des commits

Commencer chaque message de commit par l’un des préfixes suivants, suivi d’une description courte :

- `feat:` ajout d’une fonctionnalité — `feat: ajouter la gestion des passagers`
- `fix:` correction d’un problème — `fix: corriger la validation du formulaire`
- `docs:` modification de la documentation — `docs: préciser le lancement local`
- `chore:` maintenance ou configuration — `chore: mettre à jour les dépendances`
=======
Ouvrir ensuite `http://localhost:8000` dans le navigateur.

## Branches et commits

Créer une branche pour chaque étape, avec le nom `etape-<numero>-<sujet>`. Par exemple, la branche de la base de données est `etape-1-base`.

Les messages de commit commencent par un type :

- `feat:` pour une fonctionnalité
- `fix:` pour une correction
- `docs:` pour la documentation
- `chore:` pour une tâche de maintenance

Exemple : `docs: mise à jour du README`.
>>>>>>> 51c1358 (feat: schéma SQLite)
