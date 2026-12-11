# Note de recherche

## Périmètre et limites

Le cahier des charges contenant les tableaux « Fonctionnalités » et « Design d’interface » n’est pas présent dans les fichiers fournis au dépôt. La note ci-dessous traite les besoins observables dans les prompts du projet et le code ; elle ne prétend pas couvrir les pistes absentes du cahier des charges original. Les liens officiels ou reconnus ci-dessous ont été ouverts et vérifiés.

## Fonctionnalités

### Routage et séparation des responsabilités

Flight associe les méthodes et chemins HTTP aux actions de contrôleur, ce qui correspond à un fichier de routes par module.  
Les contrôleurs appliquent les rôles, puis délèguent la validation métier et l’accès SQL aux services et repositories.  
Ce découpage conserve un chemin lisible entre requête HTTP, règles, données et vue, adapté à l’application.  
Source : [Flight PHP, routage](https://docs.flightphp.com/en/v3/learn/routing).

### Requêtes et transactions

PDO permet de préparer une requête puis de l’exécuter avec des paramètres, séparant les valeurs des instructions SQL.  
Les dépôts utilisent cette approche pour les identifiants, recherches, filtres et écritures ; le tri est sélectionné dans des listes autorisées.  
Les réservations multi-lignes sont enregistrées dans une transaction SQLite afin que l’ensemble soit validé ou annulé ensemble.  
Sources : [PHP, requêtes préparées PDO](https://www.php.net/manual/en/pdo.prepared-statements.php) et [SQLite, transactions](https://www.sqlite.org/lang_transaction.html).

### Authentification et récupération du compte

`password_hash` et `password_verify` évitent de conserver le mot de passe en clair et permettent de vérifier un hash.  
La récupération utilise un jeton aléatoire dont seul le hash est stocké ; le lien expire et ne peut être consommé qu’une fois.  
Les comptes sont relus en base pour appliquer leur rôle et leur état, et les modifications sensibles du profil demandent le mot de passe actuel.  
Sources : [PHP, `password_hash`](https://www.php.net/manual/en/function.password-hash.php) et [PHP, `password_verify`](https://www.php.net/manual/en/function.password-verify.php).

### Protection des requêtes d’écriture

Une session authentifiée transmet automatiquement ses cookies avec les requêtes du navigateur, ce qui rend les formulaires d’écriture sensibles au CSRF.  
Un jeton de session vérifié par les contrôleurs accompagne les POST ; les opérations de modification ne sont pas exposées en GET.  
Cette protection complète les contrôles de rôle, mais ne remplace pas l’échappement des sorties et la prévention des injections de script.  
Source : [OWASP, Cross-Site Request Forgery Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html).

## Design d’interface

### Formulaires et retours

Les formulaires HTML relient champs, libellés et envoi au serveur ; les attributs natifs aident à signaler les saisies requises.  
La validation serveur reste l’autorité, car les contrôles du navigateur ne remplacent pas la validation métier.  
Les erreurs, succès, chargements et listes vides sont présentés avec du texte explicite et des actions identifiables.  
Source : [MDN, élément HTML `form`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/form).

### Contraste et états visuels

La couleur ne doit pas être le seul moyen de communiquer un statut ; un libellé accompagne les messages et états.  
Les couleurs Bootstrap locales sont conservées pour limiter les écarts entre écrans et le style décoratif est évité.  
Le contraste réel des couleurs doit toutefois être vérifié sur l’interface finale, car cette note ne constitue pas une mesure automatisée.  
Source : [W3C WAI, WCAG 2.2 — contraste minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html).

### Tableau de bord

Le tableau présente période et provenance pour chaque indicateur afin de rendre les agrégats vérifiables contre les listes.  
Le graphique par ligne est une barre HTML/CSS sans bibliothèque externe, accompagnée de valeurs textuelles.  
Les alertes de départ presque complet ne remplacent pas les places restantes affichées dans la liste des départs.  
Source technique : [MDN, éléments de formulaire HTML](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/form). Le seuil métier est celui demandé pendant la réalisation du tableau de bord.

## Choix techniques

PHP, Flight, PDO et SQLite restent conformes à la pile imposée par le projet. Les requêtes préparées, les transactions pour les réservations, l’échappement HTML et les jetons CSRF reprennent les mécanismes adaptés aux écrans déjà demandés. L’absence de dépendance graphique garde le tableau de bord aligné sur la contrainte du projet et son installation locale.

## Points non résolus

- Fournir le cahier des charges original et ses tableaux pour relier chaque piste demandée à une réponse de recherche dédiée.
- Vérifier visuellement les liens de navigation avec les comptes de démonstration et mesurer les contrastes sur les pages finales.
- Fournir le modèle officiel `Flightphp-Avancement-20260712.md` avant de compléter son contenu sans en modifier la structure.
