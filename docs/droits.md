# Droits d'accès

Le rôle et l'état du compte sont relus dans la base à chaque requête. Seuls les comptes actifs peuvent accéder aux pages réservées aux utilisateurs connectés. Les rôles sont hiérarchisés : un rôle supérieur possède aussi les droits des rôles inférieurs.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---:|---:|---:|---:|
| Se connecter, s'inscrire ou demander un nouveau mot de passe | Oui | Non | Non | Non |
| Consulter les lignes et les départs | Non | Oui | Oui | Oui |
| Gérer les passagers et les réservations | Non | Oui | Oui | Oui |
| Gérer les lignes et les départs | Non | Non | Oui | Oui |
| Consulter le tableau de bord | Non | Non | Oui | Oui |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

`Auth::requireLogin()` redirige un visiteur vers `/login`. `Auth::requireRole('manager')` autorise les gestionnaires et les administrateurs. Si un compte connecté n'a pas le niveau demandé, l'application répond avec une page d'accès interdit et le code HTTP 403.
