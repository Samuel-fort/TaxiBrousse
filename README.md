# TaxiBrousse

Application de gestion d’une coopérative de taxi-brousse.

## Prérequis

- PHP 7.4 ou plus récent
- Extensions PHP PDO et PDO SQLite
- Composer
- Git

## Installation

À la racine du dépôt, installer les dépendances :

```bash
composer install
```

## Lancement

Démarrer le serveur PHP intégré depuis la racine du projet :

```bash
php -S localhost:8000 -t public
```

Ouvrir ensuite [http://localhost:8000](http://localhost:8000).

## Branches

Créer une branche dédiée à chaque étape de travail, à partir de la branche principale. Utiliser le format `etape/<numero>-<sujet>`, par exemple `etape/01-authentification`. Une branche ne doit contenir que les changements de son étape.

## Format des commits

Commencer chaque message de commit par l’un des préfixes suivants, suivi d’une description courte :

- `feat:` ajout d’une fonctionnalité — `feat: ajouter la gestion des passagers`
- `fix:` correction d’un problème — `fix: corriger la validation du formulaire`
- `docs:` modification de la documentation — `docs: préciser le lancement local`
- `chore:` maintenance ou configuration — `chore: mettre à jour les dépendances`
