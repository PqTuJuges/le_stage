# Suivi des stages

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
php artisan migrate:fresh --seed   # recrée la base avec les comptes de démonstration
composer dev            # serveur de développement
```

Comptes de démonstration (mot de passe : `password`) :

| Rôle                | E-mail                    |
| ------------------- | ------------------------- |
| Superviseur         | `superviseur@example.com` |
| Étudiant            | `etudiant@example.com`    |
| Étudiant sans stage | `sans-stage@example.com`  |

Le seeder crée aussi les 24 stagiaires du tableur du client, avec l'e-mail `prénom.nom@etu.example` et le mot de passe `password`. Par exemple, `camille.rasquin@etu.example` (convention signée), `chloe.dethier@etu.example` (convention non revenue : l'encodage est refusé par R1) ou `quentin.fontaine@etu.example` (pas de convention, mais déjà employé : l'encodage est accepté par R1).

## Mise en ligne

L'application tourne sur **http://sa656c516-3154-4f50-8bf1-7b9dd1c24a67.onlinehome.fr** (IONOS Hébergement Web Plus, mêmes comptes de démonstration).

Le domaine système d'IONOS n'a pas de certificat SSL : le site est servi en HTTP. Le domaine pointe sur le dossier `le_stage/public`, ce qui garde `.env`, la base SQLite et les conventions hors d'atteinte. Sur le serveur, PHP 8.4 s'appelle `php8.4`, et Node n'est pas disponible : le front est compilé en local.

Mettre le serveur à jour après une fusion dans `main` :

```bash
# Sur son PC, à jour avec main
npm run build
scp -r public/build UTILISATEUR@HOTE:le_stage/public/

# Sur le serveur, en SSH
cd le_stage
git pull
php8.4 composer.phar install --optimize-autoloader
php8.4 artisan migrate --force
```

## Rôles et droits

| Action                                         | Superviseur |         Étudiant          |
| ---------------------------------------------- | :---------: | :-----------------------: |
| Se connecter, gérer son profil                 |     oui     |            oui            |
| Créer un compte étudiant                       |     oui     |            non            |
| Créer un stage                                 |     oui     |            non            |
| Signer une convention (une seule fois)         |     oui     |            non            |
| Voir le tableau de bord global                 |     oui     |            non            |
| Voir « Mon journal » / « Encoder une journée » |     non     |            oui            |
| Encoder, modifier, supprimer des heures        |     non     | oui, sur son propre stage |
| Voir la liste des stages                       |     oui     |            non            |

Toute action interdite renvoie une erreur **403** ; un visiteur non connecté est redirigé vers la page de connexion.

Où c'est implémenté :

- `routes/web.php` : groupes `role:supervisor` (`/superviseur/...`) et `role:intern` (`/etudiant/...`).
- `app/Http/Middleware/EnsureUserHasRole.php` : contrôle du rôle.
- `app/Policies/` : contrôle par objet (par exemple, un étudiant ne touche pas au journal d'un autre).

## Pages publiques

- **Accueil** (`/`) : présentation de l'application et bouton « Se connecter » (ou « Tableau de bord » si on est connecté).
- **À propos** (`/a-propos`) et **Mentions légales** (`/mentions-legales`), accessibles sans compte.

## Fonctionnalités étudiant

- **Mon journal** (`/etudiant/journal`) : liste des journées, la plus récente en premier, et total d'heures.
- **Encoder une journée** (`/etudiant/journal/encoder`) : date, nombre d'heures, lieu (sur place / à distance) et tâches effectuées.

## Liste des stages

`/superviseur/stages` (superviseur, lien « Stages » dans le menu), implémentée dans `InternshipController@index` :

- **recherche** par nom d'entreprise ou nom d'étudiant ;
- **filtre** convention signée / en attente ;
- **tri** par entreprise, début, fin ou convention (clic sur l'en-tête, ▲ / ▼), avec une liste blanche des colonnes autorisées ;
- **pagination** de 10, qui garde la recherche, le filtre et le tri d'une page à l'autre.

## Créer un stagiaire et son stage

- **Nouveau stagiaire** (`/superviseur/etudiants/creer`, bouton « + Nouveau stagiaire » dans la liste) : nom, e-mail et mot de passe provisoire. Le compte est créé avec le rôle étudiant, puis on arrive directement sur « Nouveau stage ».
- **Nouveau stage** (`/superviseur/stages/creer`, bouton « + Nouveau stage ») : ne propose que les étudiants qui n'ont pas encore de stage. Formulaire complet (entreprise, n° BCE, maître de stage, dates, « travaille déjà dans l'entreprise ») et **scan PDF de la convention** (5 Mo max). Le scan est rangé dans `storage/app/private/conventions/` sous un nom aléatoire, jamais dans `public/`.
- Les erreurs s'affichent en français, sous le champ concerné.

## Règles métier

R1 à R3 sont implémentées dans `app/Http/Requests/Journal/StoreJournalEntryRequest.php` (R1 via `Internship::canLogHours()`) et testées dans `tests/Feature/Journal/JournalRulesTest.php`. R4 est testée dans `tests/Feature/InternshipRulesTest.php`.

| Règle  | Énoncé                                                                                  | Erreur renvoyée |
| ------ | --------------------------------------------------------------------------------------- | --------------- |
| **R1** | La convention doit être signée, sauf si l'étudiant travaille déjà dans l'entreprise.    | `agreement`     |
| **R2** | La journée doit se situer dans la période du stage (début et fin inclus).               | `worked_on`     |
| **R3** | Une seule entrée par jour et par stage.                                                 | `worked_on`     |
| **R4** | Un stage se termine avant le 1er mai (création du stage, `InternshipController@store`). | `ends_on`       |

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
- `InternshipListTest.php` : liste des stages (accès, recherche, filtre, tri, pagination) et pages « Nouveau stage » et « Nouveau stagiaire ».
- `SeederTest.php` : données de démonstration (26 étudiants dont un sans stage, cas de Chloé et Quentin, R4, 3 pages).
- `InternshipRulesTest.php` : R4 (30 avril accepté, 7 mai refusé) et scan PDF de la convention (PDF accepté, image refusée).
- `Auth/` : connexion en français, authentification de base.

## Intégration continue

`.github/workflows/tests.yml` s'exécute sur chaque push vers `main` et sur chaque pull request :

1. installation (`composer setup`), avec création de la base SQLite ;
2. sur les pull requests, correction automatique du style (Pint et `vp check --fix`) et commit des corrections ;
3. `composer ci:check` : lint et format du front, `vue-tsc`, Pint (`--test`), Larastan, puis les tests.

Sur `main`, aucune correction automatique n'est faite : lancez `composer lint` et `npm run check:fix` avant de pousser.

## Limites connues

- Le scan de la convention est enregistré mais pas encore téléchargeable depuis l'interface.
- Il n'y a pas d'écran « fiche d'un stage » : la convention se signe depuis le tableau de bord.
- La modification et la suppression d'une journée existent côté serveur (testées) mais pas encore dans l'interface.
