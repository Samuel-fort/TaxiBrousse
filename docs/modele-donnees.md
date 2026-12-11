# Modèle de données

La base contient neuf tables. Les noms des tables et des colonnes sont en anglais ; les noms correspondent aux libellés métier de l'application.

```mermaid
erDiagram
    users {
        INTEGER id PK
        TEXT last_name
        TEXT first_name
        TEXT email UK
        TEXT password_hash
        TEXT phone
        TEXT role
        TEXT status
        TEXT created_at
    }

    password_reset_tokens {
        INTEGER id PK
        INTEGER user_id FK
        TEXT token_hash UK
        TEXT expires_at
        TEXT used_at
        TEXT created_at
    }

    audit_logs {
        INTEGER id PK
        INTEGER user_id FK
        TEXT action
        TEXT entity
        INTEGER entity_id
        TEXT created_at
    }

    login_attempts {
        TEXT email PK
        INTEGER failed_attempts
        TEXT locked_until
        TEXT updated_at
    }

    customers {
        INTEGER id PK
        TEXT last_name
        TEXT first_name
        TEXT phone UK
        TEXT cin
        TEXT created_at
        TEXT deleted_at
    }

    categories {
        INTEGER id PK
        TEXT name UK
        TEXT origin
        TEXT destination
        TEXT deleted_at
    }

    products {
        INTEGER id PK
        INTEGER category_id FK
        TEXT departure_at
        INTEGER price
        INTEGER seats
        TEXT deleted_at
    }

    orders {
        INTEGER id PK
        INTEGER customer_id FK
        INTEGER user_id FK
        TEXT status
        INTEGER paid
        TEXT created_at
        TEXT deleted_at
    }

    order_lines {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER product_id FK
        INTEGER quantity
        INTEGER unit_price
    }

    categories ||--o{ products : "propose"
    users ||--o{ audit_logs : "effectue"
    users ||--o{ password_reset_tokens : "réinitialise"
    customers ||--o{ orders : "concerne"
    users ||--o{ orders : "enregistre"
    orders ||--|{ order_lines : "contient"
    products ||--o{ order_lines : "est reserve"
```

## Contraintes

- Chaque table a une clé primaire `id` générée automatiquement.
- Les adresses `email` des comptes, les téléphones des passagers et les noms de lignes sont uniques.
- Le rôle d'un compte est `user`, `manager` ou `admin`. Son état est `pending`, `active` ou `disabled`. Un compte commence en attente d'activation.
- Une réservation a l'état `confirmed` ou `cancelled`. La colonne `paid` vaut `0` pour non payé et `1` pour payé.
- Les jetons de réinitialisation sont stockés sous forme hachée, expirent après 30 minutes et sont consommés une seule fois.
- Le journal conserve l’action, l’entité, son identifiant et l’auteur, sans données de formulaire, mot de passe ni jeton.
- Le prix et le prix unitaire sont des nombres entiers en ariary et ne peuvent pas être négatifs. Le nombre de places et la quantité doivent être supérieurs à zéro.
- Les clés étrangères relient les départs à une ligne, les réservations à un passager et à un compte, et leurs lignes aux réservations et aux départs. `ON DELETE RESTRICT` empêche la suppression d'un enregistrement encore utilisé ; les jetons de réinitialisation sont supprimés avec leur compte.
- Les colonnes `deleted_at` permettent de marquer certains enregistrements comme supprimés sans les effacer de la base.
- Les index accélèrent les recherches par clés étrangères et les tris fréquents sur les noms, dates et états.
- Pour une base déjà créée, exécutez `php database/migrate.php` afin d'ajouter les tables des jetons et du journal sans recréer les données.
