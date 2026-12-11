# Maquettes fonctionnelles

## Persona

**Miora, agente de réservation** enregistre les passagers et leurs réservations, retrouve un dossier par la recherche, puis vérifie le paiement. Le gestionnaire organise les lignes et les départs, consulte les indicateurs et restaure les éléments supprimés. L’administrateur active les comptes et consulte le journal.

## Parcours « réserver une place »

1. L’agent se connecte avec son compte actif.
2. Depuis le menu, elle ouvre **Réservations**, puis **Créer une réservation**.
3. Elle choisit un passager et un ou plusieurs départs à venir, puis saisit les quantités.
4. Le serveur vérifie la disponibilité avant d’enregistrer la réservation.
5. Un message confirme la création et mène à la fiche de la réservation.
6. La fiche présente les départs, les quantités, le total et l’état du paiement.

## Écrans

### Connexion

```text
Coopérative taxi-brousse
Accueil / Connexion

Connexion
Adresse e-mail     [________________________]
Mot de passe       [________________________]
[Se connecter]
Mot de passe oublié ?
```

Le formulaire conserve l’adresse en cas d’erreur. Le mot de passe n’est pas réaffiché. Une erreur d’identifiants est écrite et annoncée par un message textuel.

### Liste

```text
Coopérative taxi-brousse
Accueil / Réservations

Réservations
[Créer une réservation]
Recherche [____________] Statut [Tous] Paiement [Tous] [Rechercher]

Réservation | Passager | État | Paiement | Date de création
...
[Précédent]             Page 1 sur 2             [Suivant]
```

La liste utilise un tableau, la recherche et les filtres sont envoyés en GET. Un résultat vide affiche un message qui distingue la liste vide d’une recherche sans résultat.

### Fiche

```text
Accueil / Réservations / Fiche n°12

Réservation 12
Passager, date, état, paiement

Départs réservés
Ligne | Départ | Quantité | Prix unitaire | Total
...
Total de la réservation
[Modifier] [Marquer comme payée] [Annuler]

Historique
Date | Compte | Action
...
```

Les actions visibles dépendent du rôle et de l’état de la réservation. Un message textuel indique si aucune ligne ou aucun historique n’est disponible.

### Formulaire

```text
Accueil / Réservations / Nouvelle réservation

Nouvelle réservation
Passager [Sélectionner un passager]
Départs
Ligne, date et places restantes
Quantité [__]
...
[Enregistrer la réservation] [Annuler]
```

Les erreurs sont affichées près des champs concernés. Après soumission, le bouton indique l’envoi et est désactivé pour éviter un double envoi. Une erreur serveur conserve les valeurs saisies.

### Tableau de bord

```text
Accueil / Tableau de bord

Tableau de bord
Du [date] Au [date] [Afficher la période]

Indicateur | Valeur | Période | Source
Montant encaissé | ... | ... | Réservations confirmées et payées
Places réservées | ... | ... | Réservations confirmées
Taux de remplissage | ... | ... | Places réservées / capacité
Réservations impayées | ... | ... | Réservations confirmées non payées

Places réservées par ligne
Ligne | Places réservées | Barre

Départs presque complets
...
```

Les dates choisies et les sources sont affichées. Les barres sont rendues en HTML/CSS sans bibliothèque graphique. Une période sans départs ou sans alerte est décrite par un message.

## États d’interface

| État | Présentation |
|---|---|
| Chargement | Le bouton de soumission affiche « Envoi en cours… », un indicateur et ne peut pas être soumis une seconde fois. |
| Succès | Message textuel dans la page suivante après redirection. |
| Erreur | Message explicite, près du champ ou dans la zone de notification ; aucune erreur technique n’est affichée. |
| Liste vide | Texte adapté à l’écran, par exemple « Aucun passager enregistré. » ou « Aucun résultat ne correspond à ces critères. » |

## Charte d’interface

- **Couleurs** : fond blanc, texte sombre, liens et boutons primaires Bootstrap bleu. Garder les couleurs d’état accompagnées d’un libellé explicite.
- **Contraste** : vérifier les couples texte/fond selon les critères WCAG avant un changement de palette ; ne pas communiquer un état uniquement par sa couleur.
- **Police** : police système fournie par Bootstrap.
- **Espacements** : grille et utilitaires Bootstrap (`container`, `row`, `g-*`, `mb-*`, `py-*`) ; formulaires sans carte décorative.
- **Navigation** : menu filtré par rôle, entrée active et fil d’Ariane séparé par `/`.
- **Composants** : tableaux pour les listes et historiques, formulaires HTML natifs, messages Bootstrap avec texte, pagination libellée, graphique en barres HTML/CSS.
