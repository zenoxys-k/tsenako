# Tsenako – gestion de stock (Flight PHP + SQLite)

## Installation

1. `composer install` (à la racine du projet, là où se trouve `vendor/`).
2. Copier `app/config/config_sample.php` vers `app/config/config.php` et l'adapter (adresse de l'application).
3. Créer la base **de zéro** : `php app/database/init_db.php --fresh` (schéma + données de démo).
   Une base déjà existante se met à niveau toute seule (`database/upgrade.php`).
4. Lancer : `php -S localhost:8000 -t public`.

Comptes de démo (voir `database/seed.sql`, à ne jamais utiliser en production) :
`admin@example.com` / `Admin123!` et `user@example.com` / `User1234!`.

## Tests automatiques

`for t in app/tests/*_test.php; do php $t; done` – chaque fichier affiche `OK` / `ÉCHEC` par vérification.
Les tests d'interface réseau (hors ligne, nouvel essai) ont aussi été passés dans Chromium (Playwright) : voir « Étape 4 ».

## Étape 3 – Préférences

- Table `user_preferences` (langue `fr`/`en`, notifications actives ou non), une ligne par utilisateur, côté serveur.
- Écran : `/profil` (section « Préférences ») ; route `POST /profil/preferences`.
- Textes : `app/lang/fr.php` et `app/lang/en.php`, lus par `t('cle')` (classe `utils/I18n.php`).
  Clé absente en anglais → texte français. Un test vérifie que les deux fichiers ont les mêmes clés.
- Les notifications actives affichent le nombre de produits en alerte de stock dans le menu.

## Étape 4 – Perte de connexion

- `views/_assets.php` : les formulaires POST partent avec `fetch`. Réseau coupé : la page et la saisie restent,
  un message s'affiche avec un bouton « Réessayer », et une bannière suit l'état en ligne / hors ligne.
  Sans JavaScript, l'envoi classique du navigateur fonctionne toujours.
- Anti-doublon : chaque formulaire contient un `_request_id` unique (`Csrf::field()`), mémorisé dans `processed_requests`
  (`BaseController::claimRequest`). Un second envoi avec le même identifiant n'est pas rejoué ; il renvoie vers le résultat.

## Fonctions non terminées ou limites connues

- Traduction **partielle** : menu, accueil, connexion, profil, pages d'erreur et titres principaux sont en français/anglais ;
  produits, commandes, catégories, tableau de bord, inscription et la plupart des messages de validation restent en français.
- Les visiteurs non connectés voient toujours le français (la langue est un réglage du compte).
- L'envoi par `fetch` remplace le contenu de la page sans la recharger : à relire sur plusieurs navigateurs et au clavier / lecteur d'écran.
- Délai d'attente d'envoi (20 s) non testé.
- Code non relié : `controller/CustomerController` et `views/customers/` n'ont aucune route ; restes du squelette Flight
  (`controllers/ApiExampleController.php`, `views/prod/`, `commands/SampleDatabaseCommand.php`).
- Les e-mails ne sont pas envoyés : ils sont écrits dans `app/log/mails.log` (aucun identifiant de messagerie dans le code).
- Relecture sur téléphone et ordinateur : à faire par le binôme.
