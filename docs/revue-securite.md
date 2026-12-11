# Revue de sécurité

Revue des routes, des contrôles côté serveur et des sorties des vues. Les rôles sont hiérarchiques : `user` inclut les accès utilisateur, `manager` ceux du gestionnaire et `admin` tous les droits. Les écritures POST sont protégées par le jeton CSRF vérifié dans le contrôleur.

## Routes

| Méthode | URL | Rôle exigé | Contrôle d’accès et validation | CSRF |
|---|---|---|---|---|
| GET | `/` | Public | Affiche l’accueil et les liens permis au compte courant. | — |
| GET | `/register`, `/login` | Public | Formulaires publics. | — |
| POST | `/register` | Public | Inscription validée côté serveur ; le rôle et l’état initial sont définis côté serveur. | Oui |
| POST | `/api/validate/register` | Public | Validation uniquement, même validateur que l’inscription. | Oui |
| POST | `/login` | Public | Authentification par mot de passe, compte actif requis, tentatives limitées. | Oui |
| POST | `/logout` | Session avec jeton | Déconnexion par POST. | Oui |
| GET | `/forgot-password` | Public | Formulaire public. | — |
| POST | `/forgot-password` | Public | Vérifie le format de l’adresse ; même réponse que l’adresse existe ou non. | Oui |
| GET | `/reset-password` | Public | Jeton haché recherché, date d’expiration et état du compte vérifiés. | — |
| POST | `/reset-password` | Public avec jeton valide | Vérifie le jeton, la longueur minimale et la confirmation du nouveau mot de passe. | Oui |
| GET | `/audit` | Admin | `Auth::requireRole('admin')`. | — |
| GET | `/users` | Admin | `Auth::requireRole('admin')`. | — |
| POST | `/users/status`, `/users/role` | Admin | Rôle et état en liste blanche ; identifiant positif ; modification du compte courant interdite. | Oui |
| GET | `/dashboard` | Manager+ | `Auth::requireRole('manager')` ; période et dates validées. | — |
| GET | `/profile` | User+ | `Auth::requireRole('user')` ; données limitées au compte courant. | — |
| POST | `/profile` | User+ | Identité issue de la session ; validation des champs ; mot de passe actuel vérifié pour changer l’e-mail ou le mot de passe. | Oui |
| GET | `/clients` | User+ | Authentification requise ; recherche et pagination bornées ; tri sur colonnes autorisées. | — |
| GET | `/clients/new`, `/clients/@id/edit`, `/clients/@id` | User+ | Authentification ; fiche active et identifiant validé pour les routes de fiche. | — |
| POST | `/clients`, `/clients/@id/edit` | User+ | Validation des champs et unicité du téléphone ; mise à jour limitée à l’identifiant validé. | Oui |
| GET | `/clients/@id/delete` | Manager+ | Authentification manager ; fiche active et identifiant validé. | — |
| POST | `/clients/@id/delete` | Manager+ | Suppression logique d’un passager actif. | Oui |
| GET | `/categories` | User+ | Authentification ; recherche, pagination et tri autorisé. | — |
| GET | `/categories/@id` | User+ | Identifiant validé ; ligne active requise. | — |
| GET | `/categories/new`, `/categories/@id/edit`, `/categories/@id/delete` | Manager+ | Authentification manager ; ligne active requise pour les routes avec identifiant. | — |
| POST | `/categories`, `/categories/@id/edit` | Manager+ | Validation des champs et du nom unique ; cible active pour modification. | Oui |
| POST | `/categories/@id/delete` | Manager+ | Suppression logique ; refus si des départs actifs existent. | Oui |
| GET | `/products` | User+ | Authentification ; recherche, filtres, pagination et tri autorisé. | — |
| GET | `/products/@id` | User+ | Identifiant validé ; départ actif requis. | — |
| GET | `/products/new`, `/products/@id/edit`, `/products/@id/delete` | Manager+ | Authentification manager ; départ actif requis pour les routes avec identifiant. | — |
| POST | `/products`, `/products/@id/edit` | Manager+ | Ligne, date, prix et capacité validés ; capacité compatible avec les réservations. | Oui |
| POST | `/products/@id/delete` | Manager+ | Suppression logique ; refus si des réservations confirmées existent. | Oui |
| GET | `/orders` | User+ | Authentification ; recherche, filtres, pagination et tri autorisé. | — |
| GET | `/orders/new`, `/orders/@id`, `/orders/@id/edit`, `/orders/@id/cancel` | User+ | Authentification ; identifiant et état de réservation vérifiés. | — |
| POST | `/orders`, `/orders/@id/edit` | User+ | Passager, départs, quantités, état et places disponibles validés dans une transaction. | Oui |
| POST | `/orders/@id/cancel`, `/orders/@id/payment` | User+ | Identifiant valide ; réservation active et confirmée ; paiement limité à `0` ou `1`. | Oui |
| GET | `/orders/@id/delete` | Manager+ | Authentification manager ; réservation active requise. | — |
| POST | `/orders/@id/delete` | Manager+ | Suppression logique de la réservation active. | Oui |
| GET | `/trash` | Manager+ | `Auth::requireRole('manager')`. | — |
| POST | `/trash/@type/@id/restore` | Manager+ | Type autorisé, identifiant positif ; parent, unicité et capacité contrôlés. | Oui |

## Contrôles transversaux

- **SQL** : valeurs utilisateur liées par requêtes préparées ; colonnes et directions de tri choisies dans des listes autorisées. Les identifiants dynamiques des lignes de réservation utilisent des paramètres individuels.
- **Sorties** : les valeurs dynamiques des vues passent par `e()`. Le contenu de vue assemblé par Flight est rendu comme HTML applicatif.
- **Accès aux identifiants** : les routes de fiche valident les identifiants et recherchent les enregistrements actifs. Les passagers et réservations sont partagés entre les rôles utilisateur, selon la matrice des droits du projet ; les opérations de gestion sont limitées au rôle manager.
- **Mots de passe et jetons** : les mots de passe utilisent `password_hash` et `password_verify`. Les jetons de réinitialisation ne sont pas stockés en clair ni écrits dans le journal d’audit. Le journal contient uniquement l’auteur, l’action, l’entité, son identifiant et la date.
- **CSRF** : chaque route POST recensée vérifie un jeton de session avant son écriture.

## Interface

Les vues ont été confrontées aux règles d’interface fournies pour le projet : fond neutre, police système, absence d’effets décoratifs, tableaux pour les listes, états avec libellés, messages textuels, états vides et indication d’envoi. Les liens de navigation du menu correspondent à des routes enregistrées. La liste blanche des rôles et l’entrée active sont calculées côté serveur.

Les contrastes n’ont pas fait l’objet d’une mesure automatisée dans cette revue. Référence de contrôle : [WCAG 2.2, contraste minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html).

## Vérification ciblée

Avec un compte utilisateur, `/users` et `/dashboard` répondent `403`. `/products/create` ne correspond à aucune route : il affiche une page introuvable avec le statut `404`. Le formulaire de création existant est `/products/new` et exige le rôle manager.

## Résultat

Aucune vulnérabilité exploitable n’a été relevée dans les routes examinées. Le test HTTP ciblé a toutefois révélé et corrigé le statut `200` erroné renvoyé pour une page produit inexistante ; celle-ci renvoie maintenant `404`. La table `audit_logs` ne contient aucun champ de mot de passe ou de jeton. L’évaluation est statique et ne remplace pas un test de déploiement avec une configuration de production.
