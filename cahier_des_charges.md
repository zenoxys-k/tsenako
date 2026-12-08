# Cahier des charges : Tsenako, application de gestion de commerce

Travail en binôme · Décembre 2026 · ITUniversity

| Champ | Valeur |
|---|---|
| Projet | **Tsenako** (« mon marché ») |
| Contexte choisi | Magasin (commerce de détail) |
| Membre 1 (M1) | harryj0n5, ETU003922 |
| Membre 2 (M2) | zenoxys-k, ETU004145 |
| Dépôt Git | https://github.com/harryj0n5/magasin.git |
| Pile technique | PHP ≥ 7.4, FlightPHP v3, SQLite via PDO, Composer |

---

## 1. Contexte et objectif

Un petit magasin souhaite une application web pour gérer ses **clients**, ses **produits** (avec leur stock) et, à terme, ses **commandes**. Les employés saisissent les données au quotidien, le gestionnaire pilote l'activité, l'administrateur gère les comptes et les droits.

Tsenako adapte le cadre général du cahier des charges de l'ITUniversity au contexte « magasin » : les libellés (clients, produits, catégories, stock, SKU) sont ceux d'un commerce.

Ce document fixe l'essentiel. Les détails sont décidés et justifiés par le binôme dans la note de recherche et dans le fichier de suivi `Flightphp-Avancement-20260712.md`.

---

## 2. Organisation et consignes

- Les deux membres participent à la recherche, à la conception et à la démonstration ; chacun sait présenter l'ensemble du projet.
- Chaque piste de recherche reçoit une réponse de 3 à 5 lignes, avec au moins une source fiable.
- Chaque choix technique (outil, méthode, bibliothèque) est justifié.
- Toute valeur chiffrée (taille, contraste, durée, limites) s'appuie sur une source citée.
- Les points ouverts ou non résolus sont signalés clairement (voir section 10).

**Règles de travail Git**

- Une tâche = une branche `feature/<id-tâche>-<sujet>`.
- Messages de commit lisibles, préfixés : `feat:`, `fix:`, `docs:`.
- Relecture par l'autre membre avant fusion dans `main`.
- `.gitignore` : `vendor/`, `app/config/config.php`, `*.sqlite`, `*.log`.

**Répartition dominante**

| Membre | Dominante |
|---|---|
| M1 | Données, logique métier, droits d'accès, sécurité des routes |
| M2 | Authentification, vues, interface, maquettes |

---

## 3. Rôles et droits

- **Visiteur** : personne non connectée.
- **Utilisateur** : employé qui saisit les données courantes.
- **Gestionnaire** : responsable de l'activité.
- **Administrateur** : responsable des comptes, des catégories et des droits.

Le rôle est stocké dans `users.role`, limité par `CHECK` à `user`, `gestionnaire`, `admin`. Le rôle « Visiteur » n'est pas stocké : c'est l'absence de session. Le rôle est **toujours attribué côté serveur**, jamais lu depuis un formulaire.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la page d'accueil, s'inscrire, se connecter | Oui | Oui | Oui | Oui |
| Consulter le tableau de bord et son profil | Non | Oui | Oui | Oui |
| Consulter la liste et le détail des clients | Non | Oui | Oui | Oui |
| Créer et modifier un client | Non | Non | Oui | Oui |
| Supprimer un client | Non | Non | Oui | Oui |
| Consulter le catalogue de produits | Non | Oui | Oui | Oui |
| Créer / modifier / supprimer ses produits (corbeille personnelle) | Non | Oui | Oui | Oui |
| Modifier ou supprimer les produits de tous | Non | Non | Oui | Oui |
| Gérer les catégories | Non | Non | Non | Oui |
| Purger définitivement (corbeille de tous) | Non | Non | Non | Oui |
| Changer le rôle d'un compte | Non | Non | Non | Oui |

Les droits sont vérifiés **côté serveur** : middleware sur les groupes de routes, puis contrôle dans le service. Masquer un bouton dans la vue ne suffit pas.

---

## 4. Fonctionnalités attendues

| Besoin | Fonctionnalités attendues dans Tsenako | Pistes de recherche |
|---|---|---|
| Authentification | Inscription (8 caractères min., 1 lettre, 1 chiffre), connexion, déconnexion (`POST /logout`), mot de passe oublié par e-mail simulé. Mot de passe haché (`password_hash` / `password_verify`), message d'échec neutre, régénération de session, limite de 5 échecs / 15 min par e-mail et IP | Comment stocker un mot de passe en sécurité ? Session ou jeton : quelle différence ? |
| Autorisation | Quatre rôles, pages et actions réservées selon le rôle, erreur 403 | Authentification et autorisation : quelle différence ? Où vérifier les droits ? |
| Navigation | Menu, une adresse par écran, page 404 personnalisée, redirection vers `/login` avec mémorisation de l'URL interne demandée | Que désigne une route ? Comment traiter une adresse inexistante ? |
| Liste | Clients et produits avec pagination SQL (`LIMIT/OFFSET`, `page`, `per_page`), recherche, filtres et tri pour les produits | Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? |
| Détail | Fiche client, fiche produit avec sa catégorie et son historique d'audit ; identifiant inexistant → 404 | En quoi consiste le problème N+1 ? Comment réagir à un identifiant inexistant ? |
| Formulaire | Création et modification avec validation côté serveur, erreurs par champ, valeurs ressaisies, jeton CSRF, bouton désactivé après envoi | Où valider les données ? Comment éviter le double envoi ? |
| Suppression | Confirmation obligatoire, suppression en POST. Clients : suppression définitive. Produits : suppression logique (`deleted_at`), corbeille, restauration, purge réservée à l'admin | Suppression logique ou définitive ? Que devient une donnée liée ? |
| Tableau de bord | Indicateurs, répartition par catégorie, alertes stock faible / nul, raccourcis | Quels indicateurs pour ce métier ? Quel graphique pour quelle donnée ? |
| Profil et paramètres | Changement de mot de passe (ancien requis), langue fr/en, notifications | Quelles modifications demandent une vérification supplémentaire ? |
| Retour utilisateur | Messages flash (succès, erreur, information), état « liste vide » avec bouton d'action, indicateur de chargement, erreurs sans détail technique | Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? |

### Règles de validation

**Clients**

- Nom : 2 à 120 caractères.
- E-mail : valide et unique.
- Téléphone : format attendu.
- Adresse : champ libre.

**Produits**

- Nom : 2 à 120 caractères.
- SKU : 2 à 40 caractères, en majuscules, unique.
- Description : 1000 caractères maximum.
- Prix, quantité, seuil d'alerte : entiers ≥ 0.
- Catégorie : obligatoire.

**Badges de stock** : Rupture (stock nul), Stock faible (stock ≤ seuil), Disponible.

---

## 5. Architecture technique

Architecture en couches : **modèle → repository → service → contrôleur → vue**.

| Couche | Rôle |
|---|---|
| Modèle | Représentation d'une entité |
| Repository | Tout le SQL (requêtes PDO préparées uniquement) |
| Service | Règles métier, validation, exceptions applicatives, contrôle des droits |
| Contrôleur | Reçoit la requête, appelle le service, choisit la vue ou la redirection |
| Vue | Gabarit PHP rendu dans un layout commun, toute sortie échappée |

**Arborescence prévue**

```
public/                 index.php, assets/css/app.css, assets/js/app.js
app/config/             routes.php, config.php (non versionné)
app/model/
app/repository/
app/service/
app/controller/
app/middlewares/        authentification, rôle, CSRF, en-têtes de sécurité
app/views/              layout.php, clients/, produits/, auth/, 404
app/utils/
app/database/           schema.sql, seed.sql, init_db.php
app/log/                mail.log (e-mails simulés)
docs/                   modele.png (ou Mermaid), maquettes/
```

**Cheminement d'une requête** : le navigateur envoie une requête HTTP (méthode + URL) au serveur PHP, qui exécute `public/index.php` et démarre FlightPHP. Flight compare l'URL et la méthode aux routes de `app/config/routes.php`, applique les middlewares, puis appelle le contrôleur. Celui-ci s'appuie sur le service et le repository (PDO/SQLite), choisit une vue, la rend dans le layout commun et renvoie la réponse HTML ou une redirection.

**Exigences de sécurité**

- Aucune route de mutation accessible en GET, ni sans jeton CSRF.
- Chaque requête SQL est préparée ; chaque sortie dans une vue est échappée.
- Mots de passe hachés ; jetons aléatoires dont seule l'empreinte SHA-256 est stockée (expiration 1 h pour le mot de passe oublié, 24 h pour la vérification d'e-mail).
- En-têtes de sécurité (niveau 3) : CSP avec nonce, `X-Frame-Options`, `X-Content-Type-Options`.

---

## 6. Données

### Entités

| Entité | Attributs principaux | Clés et contraintes |
|---|---|---|
| `users` | id, e-mail, mot de passe haché, rôle, dates | E-mail unique ; rôle limité par `CHECK` à `user` / `gestionnaire` / `admin` |
| `clients` | id, nom, e-mail, téléphone, adresse, `created_at`, `updated_at` | E-mail unique ; suppression définitive après confirmation |
| `categories` | id, nom | Nom unique |
| `products` | id, SKU, nom, description, prix, stock, seuil, `category_id`, `owner_id`, `deleted_at` | SKU unique ; prix, stock, seuil ≥ 0 ; clés étrangères vers catégorie et propriétaire en `ON DELETE RESTRICT` ; suppression logique |
| `audit_log` | id, `user_id`, action, entité, détails, date | `user_id` mis à `NULL` si l'utilisateur est supprimé |
| `user_tokens` | id, `user_id`, empreinte SHA-256, type, expiration | Seule l'empreinte est stockée |
| `login_attempts` | id, e-mail, IP, date | Sert à la limite de 5 échecs / 15 min |

### Relations

- Un utilisateur possède plusieurs produits.
- Une catégorie contient plusieurs produits ; sa suppression est refusée si elle contient des produits.
- Un utilisateur génère plusieurs entrées d'audit et plusieurs jetons.

Les clés étrangères sont activées par `PRAGMA foreign_keys = ON` à chaque connexion.

### À produire

- Attributs, types, clés et contraintes de chaque entité (`app/database/schema.sql`).
- Schéma du modèle de données (`docs/modele.png` ou Mermaid).
- Jeu de démonstration `seed.sql` : 1 administrateur, 1 gestionnaire, 1 utilisateur, 4 catégories, environ 20 clients, environ 30 produits (cas normal, stock faible, stock nul, produits en corbeille).
- Script `init_db.php` : crée la base depuis `schema.sql` et `seed.sql`, option `--fresh`.

---

## 7. Design d'interface

| Besoin de design | Décisions et livrables de Tsenako | Pistes de recherche |
|---|---|---|
| Comprendre l'utilisateur | Persona pour chaque rôle (employé, gestionnaire, administrateur) et un parcours principal | Que désigne un persona ? Un parcours utilisateur ? |
| Structurer l'information | Menu adapté au rôle connecté, une adresse par écran | Comment organiser un menu ? Que montre un tri par cartes ? |
| Identité visuelle | Palette, polices et composants décrits dans le fichier de suivi | Que contient une charte graphique ? |
| Mise en forme | Grille, échelle d'espacement, hiérarchie typographique dans `app.css` ; tableaux défilants, responsive | Quelles pratiques courantes ? |
| Couleur et accessibilité | Contraste minimal et taille de zone tactile à justifier par une source ; lien d'évitement, libellés de tableau, attributs ARIA, focus visible | Quel contraste minimal ? Quelle taille de zone tactile ? |
| Composants cohérents | Cartes, tableaux, formulaires, badges de stock et messages flash réutilisés partout | Que désigne un design system ? |
| Retour visuel et états | Pour chaque écran : normal, vide, erreur, succès, chargement | Quels états dessiner pour un composant ? |
| Prototyper et tester | Croquis dans `docs/maquettes/` : accueil, connexion, liste clients, formulaire, détail | Quels outils de maquette ? Comment tester avec peu d'utilisateurs ? |

---

## 8. Niveaux de réalisation

**Niveau 1, socle** (jalon de fin de séance, étapes 1 à 9)

- Organisation du binôme, environnement, premier « Hello » avec Flight.
- Modèle de données et base SQLite créée par script.
- Gestion des clients de bout en bout : liste paginée, détail, 404, création, modification, suppression avec confirmation.
- Inscription, connexion, déconnexion, rôles, protection des routes, CSRF.
- Maquettes, messages flash, état « liste vide », indicateur de chargement.
- README, dépôt propre, vérification sur un clone neuf.

**Niveau 2, complet** (suite du projet)

- Catégories (administrateur), produits avec recherche, filtres, tri et pagination.
- Badges de stock, tableau de bord, profil et changement de mot de passe.
- Commandes (voir point ouvert n° 1, section 10).

**Niveau 3, avancé**

- Mot de passe oublié et vérification d'e-mail (e-mails simulés dans `app/log/mail.log`).
- Corbeille avec restauration et purge, journal d'audit écrit dans une transaction.
- En-têtes de sécurité, accessibilité renforcée.

---

## 9. Livrables

- Dépôt Git avec historique de commits lisible et un `README` (installation, lancement, comptes de démonstration).
- Scripts SQL : `schema.sql`, `seed.sql`, et `init_db.php`.
- Maquettes de l'interface dans `docs/maquettes/`.
- Application fonctionnelle.
- Note de recherche : une réponse courte par piste, avec les sources consultées.
- Fichier de suivi `Flightphp-Avancement-20260712.md` complété (statuts, dates, « réalisé par », bilan, journal de séance).

**Lancement prévu**

```
composer install
php app/database/init_db.php --fresh
php -S localhost:8000 -t public
```

### Démonstration attendue

1. S'inscrire.
2. Créer un client (et une commande, si le niveau 2 inclut les commandes).
3. Filtrer une liste.
4. Tenter une action interdite (accès sans droit → 403, ou changement d'identifiant dans l'URL).
5. Supprimer avec confirmation.
6. Consulter le tableau de bord.

### Définition de « terminé »

- Le code fonctionne chez les deux membres après `git pull`.
- Les règles de sécurité de la section 5 sont respectées.
- La tâche est cochée dans `tasks.md` et reportée dans le fichier d'avancement.

---

## 10. Points ouverts

1. **Commandes** : le cahier des charges de l'ITUniversity prévoit les entités `Order` et `OrderLine` (un client passe plusieurs commandes, une commande contient plusieurs lignes, chaque ligne concerne un produit) et une démonstration avec création de commande. Le modèle actuel de Tsenako (`users`, `clients`, `categories`, `products`, `audit_log`, `user_tokens`, `login_attempts`) ne les contient pas, et `tasks.md` ne planifie aucune tâche pour elles. **Décision à prendre** : ajouter `orders` et `order_lines` au niveau 2, ou faire valider par l'enseignant un périmètre sans commandes.
2. **Nom du projet** : le dépôt et le champ « Nom du projet » du fichier de suivi indiquent `magasin`, alors que le nom retenu dans le texte du suivi et dans `tasks.md` est **Tsenako**. À harmoniser.
3. **Pistes de recherche** : le tableau du fichier de suivi n'est pas encore rempli (répartition : pistes impaires M1, pistes paires M2).
4. **Rôle Utilisateur** : le cahier des charges le décrit comme l'employé qui saisit les commandes ; ses droits actuels portent sur les produits et la consultation des clients.
5. **Valeurs chiffrées** (limite de 5 tentatives / 15 min, expirations 1 h / 24 h, contraste, zone tactile) : sources à citer dans la note de recherche.

---

## 11. Planning et répartition

| Étape | Contenu | M1 | M2 |
|---|---|---|---|
| 1 | Organisation du binôme | Dépôt Git | `.gitignore`, règles de travail |
| 2 | Environnement | Comparaison des postes | Documentation des difficultés |
| 3 | Premier « Hello » | Installation de Flight, première route | Arborescence, explication de la requête |
| 4 | Cahier des charges et recherche | Pistes impaires | Tableau des droits, pistes paires |
| 5 | Modèle de données | `users`, `categories`, `products`, `audit_log`, `init_db.php`, PDO | `clients`, `user_tokens`, `login_attempts`, schéma, `seed.sql` |
| 6 | Clients de bout en bout | Repository, service, liste, pagination, détail, 404 | Création, modification, suppression, vues |
| 7 | Authentification et rôles | Middlewares, droits, CSRF | Inscription, connexion, déconnexion, limite de tentatives |
| 8 | Maquettes et retours visuels | Messages flash, liste vide | Maquettes, CSS, indicateur de chargement |
| 9 | Jalon de fin de séance | Nettoyage, README | Vérification sur un clone neuf |
| Suite | Niveaux 2 et 3 | Catégories, produits (logique), corbeille, audit, en-têtes de sécurité | Vues produits, tableau de bord, profil, mot de passe oublié, accessibilité |

**Ordre conseillé** : lancement en commun (T1.1, T2.1/T2.2, T4.1) ; schéma avant tout code métier ; M2 prépare les vues avec des données factices pendant que M1 écrit le repository ; authentification et middlewares en parallèle ; CSS et messages en parallèle, puis nettoyage et vérification croisée.
