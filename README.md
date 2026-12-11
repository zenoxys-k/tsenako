# Tsenako

Tsenako est une application web de gestion du catalogue et du stock d'un magasin. Elle permet de gérer des produits et des catégories, de suivre les commandes, de consulter un tableau de bord et de modifier son profil. L'application est écrite en PHP avec FlightPHP et stocke ses données dans SQLite.

## Prérequis

- PHP 7.4 ou plus récent, avec les extensions PDO SQLite et `mbstring` activées.
- Composer 2.

## Installation et lancement

Depuis le dossier `tsenako` :

```sh
composer install
cp app/config/config_sample.php app/config/config.php
php app/database/init_db.php
composer start
```

Ouvrir ensuite <http://localhost:8000>.

`init_db.php` crée les tables manquantes et insère les données de démonstration si la base ne contient encore aucun utilisateur. Pour reconstruire la base locale et remettre les données de démonstration :

```sh
php app/database/init_db.php --fresh
```

Cette commande efface le fichier SQLite local avant de le recréer. Pour créer une base vide, ajouter `--no-seed` :

```sh
php app/database/init_db.php --fresh --no-seed
```

Le fichier de configuration local `app/config/config.php` n'est pas versionné. Il pointe par défaut vers `app/database.sqlite`. Les clés étrangères SQLite sont activées par l'application à chaque connexion.

## Comptes de démonstration

Après l'initialisation standard :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@example.com` | `Admin123!` |
| Utilisateur | `user@example.com` | `User1234!` |

Les mots de passe ne sont pas stockés en clair : `seed.sql` contient uniquement leurs empreintes bcrypt. Ces comptes sont réservés à la démonstration locale.

## Parcours disponibles

- Inscription, connexion, déconnexion et limitation des tentatives de connexion.
- Confirmation d'adresse e-mail et réinitialisation du mot de passe. Aucun serveur d'e-mail n'est configuré : les messages sont écrits dans `app/log/mails.log`.
- Catalogue de produits avec recherche, filtres, tri et pagination ; création, modification, historique de stock et suppression logique.
- Catégories et corbeille, avec restrictions de droits selon le rôle.
- Commandes avec lignes, total calculé depuis les lignes et suivi de statut.
- Tableau de bord et profil utilisateur.

Un compte utilisateur gère ses produits et ses commandes ; l'administrateur dispose des opérations de gestion globale prévues par l'application. Les droits sont contrôlés côté serveur.

## Base de données

- `app/database/schema.sql` décrit les tables SQLite et leurs index.
- `app/database/seed.sql` contient les comptes et produits de démonstration.
- `app/database/init_db.php` applique le schéma et charge les données de démonstration.
- `app/database/upgrade.php` ajoute `categories.deleted_at` aux anciennes bases qui ne possèdent pas encore cette colonne.

Les montants des produits et commandes sont des nombres entiers en ariary. Les produits et les catégories utilisent une suppression logique ; les commandes sont annulées plutôt que supprimées. Les règles de liens entre données sont décrites dans [`app/SUPPRESSION.md`](app/SUPPRESSION.md).

## Repères du dépôt

```text
app/controller/       Contrôleurs HTTP
app/middleware/       Contrôles d'accès
app/model/            Modèles du domaine
app/repository/       Requêtes SQLite
app/service/          Règles métier
app/views/            Pages PHP
app/database/         Schéma, données de démo et initialisation
public/assets/        CSS, polices et ressources publiques
maquettes/            Maquettes textuelles et charte graphique
```

## Maquettes et charte

Les schémas en caractères et les choix graphiques sont dans [`maquettes/`](maquettes/README.md). Ce sont des maquettes fonctionnelles de référence, pas des captures d'écran.
