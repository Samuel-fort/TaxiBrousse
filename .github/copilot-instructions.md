# Projet : gestion d'une coopérative de taxi-brousse

Réponds et écris l'interface en français. Code (classes, tables, colonnes) en anglais.
Fais uniquement ce que demande le prompt, sans fonctionnalité en plus. Aucun commit : je le fais moi-même.

## Pile
- PHP compatible 7.4 (pas de match, enum, ?->, arguments nommés), FlightPHP 2, SQLite via PDO, Bootstrap 5 local.
- Lancement : `php -S localhost:8000 -t public`. URL absolues depuis la racine (`/clients`).
- Autoload par classmap : lancer `composer dump-autoload` après toute nouvelle classe.

## Architecture
- app/controllers (HTTP), app/services (règles métier, validation), app/repositories (SQL), app/views.
- Une route par fichier de module : app/routes/<module>.php, chargés par bootstrap.php.
- Pas de SQL dans les contrôleurs ni les vues.

## Métier (nom en base = libellé affiché)
users = comptes ; customers = passagers ; categories = lignes ; products = départs ;
orders = réservations ; order_lines = lignes de réservation.
Une seule coopérative. Pas de véhicule ni de chauffeur. Paiement = statut payé / non payé.

## Rôles
- visitor : connexion, inscription, mot de passe oublié.
- user : passagers et réservations ; consulte lignes et départs.
- manager : droits de user + gestion des lignes, départs, tableau de bord.
- admin : droits de manager + comptes et rôles.
Un compte inscrit est « pending » jusqu'à activation par un admin.

## Sécurité (obligatoire)
- Requêtes préparées ; colonnes de tri choisies dans une liste blanche.
- Échappement de toute sortie avec e().
- password_hash / password_verify ; session régénérée à la connexion.
- Jeton CSRF sur tous les POST ; aucune modification en GET.
- Droits vérifiés côté serveur sur chaque route ; le rôle ne vient jamais du client.
- Validation côté serveur toujours, saisie conservée après erreur.
- Aucune erreur technique affichée à l'écran.
- Après un POST réussi : message flash, redirection, puis `exit`.

## Interface : à ne pas faire (signes d'un site généré par IA)
1. Pas de flèches décoratives (pagination : « Précédent », « Suivant »).
2. Pas de petits points (fonds pointillés, séparateurs « • »).
3. Pas de surtitres au-dessus des titres.
4. Pas de fond crème : fond blanc ou gris neutre.
5. Pas de mot en italique pour décorer.
6. Pas d'étincelles ni d'emojis.
7. Pas de mise en cartes systématique : listes en tableaux, formulaires sans carte.
8. Ne pas utiliser le mot « simple » dans l'interface.
9. Pas de sections numérotées.
10. Pas de rond vert d'état.
11. Pas de halo flou ni d'ombre diffuse.
12. Pas de police Instrument Serif : police système de Bootstrap.
13. Pas de bordure colorée à gauche.
14. Pas de rangée de trois blocs identiques.
15. Pas de pastilles (badges) : statut écrit en texte.
16. Ne pas utiliser le mot « vrai » dans l'interface.
17. Pas de chiffres inventés : tout chiffre vient de la base.
18. Pas de slogans en phrases de deux mots.
19. Pas d'apparition au défilement.
20. Pas d'effet pixel.
Libellés directs et métier. Les messages d'erreur et de succès ont un texte, pas seulement une couleur.
