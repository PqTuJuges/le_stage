# Gestion des stages

Application web de suivi des stages étudiants.

- Les **superviseurs** créent les comptes des étudiants, encodent les stages et **signent la convention de stage**.
- Les **étudiants** consultent leur stage et **encodent leurs heures** dans leur journal.

Il n'y a pas d'inscription publique : seuls les superviseurs créent des comptes.

## Technologies

Laravel 13 · Laravel Fortify (authentification) · Inertia 3 + Vue 3 + TypeScript · Tailwind CSS · Pest · Larastan · Pint · Vite+ (lint et format front).

## Installation

Prérequis : PHP 8.4, Composer, Node 22.

```bash
composer setup          # dépendances, .env, clé, base SQLite, migrations, build front
php artisan db:seed     # comptes de démonstration
composer dev            # serveur de développement
```

Comptes de démonstration (mot de passe : `password`) :

| Rôle        | E-mail                    |
| ----------- | ------------------------- |
| Superviseur | `superviseur@example.com` |
| Étudiant    | `etudiant@example.com`    |

## Rôles et droits

| Action                                         | Superviseur | Étudiant                    |
| ---------------------------------------------- | :---------: | :-------------------------: |
| Se connecter, gérer son profil                 |     oui     |             oui             |
| Créer un compte étudiant                       |     oui     |             non             |
| Créer un stage                                 |     oui     |             non             |
| Signer une convention (une seule fois)         |     oui     |             non             |
| Voir le tableau de bord global                 |     oui     |             non             |
| Voir « Mon journal » / « Encoder une journée » |     non     |             oui             |
| Encoder, modifier, supprimer des heures        |     non     | oui, sur son propre stage   |

Toute action interdite renvoie une erreur **403** ; un visiteur non connecté est redirigé vers la page de connexion.

Où c'est implémenté :

- `routes/web.php` : groupes `role:supervisor` (`/superviseur/...`) et `role:intern` (`/etudiant/...`).
- `app/Http/Middleware/EnsureUserHasRole.php` : contrôle du rôle.
- `app/Policies/` : contrôle par objet (par exemple, un étudiant ne touche pas au journal d'un autre).

## Fonctionnalités étudiant

- **Mon journal** (`/etudiant/journal`) : liste des journées, la plus récente en premier, et total d'heures.
- **Encoder une journée** (`/etudiant/journal/encoder`) : date, nombre d'heures, lieu (sur place / à distance) et tâches effectuées.

## Règles métier de l'encodage

Elles sont implémentées dans `app/Http/Requests/Journal/StoreJournalEntryRequest.php` et testées dans `tests/Feature/Journal/JournalRulesTest.php`.

| Règle  | Énoncé                                                                      | Erreur renvoyée        |
| ------ | --------------------------------------------------------------------------- | ---------------------- |
| **R1** | La convention de stage doit être signée avant d'encoder des heures.         | `agreement`            |
| **R2** | La journée doit se situer dans la période du stage (début et fin inclus).   | `worked_on`            |
| **R3** | Une seule entrée par jour et par stage.                                     | `worked_on`            |

Les règles sont des erreurs de validation (la page est réaffichée avec le message), à ne pas confondre avec les droits d'accès (403). La contrainte d'unicité `(internship_id, worked_on)` existe aussi en base comme filet de sécurité pour R3.

## Tableau de bord

Les chiffres sont calculés par la base de données (`COUNT`, `SUM`, `MAX`, `GROUP BY`) et non en chargeant toutes les journées en mémoire (`app/Http/Controllers/DashboardController.php`).

- **Superviseur** : nombre d'étudiants, étudiants sans stage, conventions à signer / signées, total d'heures, et une ligne par stage (journées, heures, dernière journée, bouton « Signer la convention »).
- **Étudiant** : total d'heures, nombre de journées, dernière journée, statut de la convention et les 5 dernières journées.

## Tests et qualité

```bash
php artisan test                 # tests Pest
composer lint                    # corrige le style PHP (Pint)
composer types:check             # analyse statique (Larastan, niveau 7)
npm run check                    # lint + format front
npm run check:fix                # corrige le front
npm run types:check              # vue-tsc
composer ci:check                # tout ce que la CI exécute
```

Tests, dans `tests/Feature/` :

- `Roles/` : droits des superviseurs et des étudiants, avec **un test par action interdite**, plus l'accès des visiteurs.
- `Journal/` : règles R1, R2, R3, validation des champs, pages « Mon journal » et « Encoder une journée ».
- `Dashboard/` : requêtes agrégées du tableau de bord.
- `Auth/` : connexion en français, authentification de base.

## Intégration continue

`.github/workflows/tests.yml` s'exécute sur chaque push vers `main` et sur chaque pull request :

1. installation (`composer setup`), avec création de la base SQLite ;
2. sur les pull requests, correction automatique du style (Pint et `vp check --fix`) et commit des corrections ;
3. `composer ci:check` : lint et format du front, `vue-tsc`, Pint (`--test`), Larastan, puis les tests.

Sur `main`, aucune correction automatique n'est faite : lancez `composer lint` et `npm run check:fix` avant de pousser.

## Limites connues

- Il n'y a pas encore de formulaires dans l'interface pour que le superviseur crée un étudiant ou un stage : ces actions existent côté serveur (`/superviseur/etudiants`, `/superviseur/stages`) et sont testées.
- La modification et la suppression d'une journée existent côté serveur (testées) mais pas encore dans l'interface.
