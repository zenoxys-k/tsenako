# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | harryj0n5 |
| ETU 1 (numéro étudiant du membre 1) | ETU003922 |
| Membre 2 (nom, prénom) | zenoxys-k |
| ETU 2 (numéro étudiant du membre 2) | ETU004145 |
| Contexte choisi (gargote, papeterie, autre) | magasin |
| Nom du projet | Tsenako (dépôt : magasin) |
| Adresse du dépôt Git | https://github.com/harryj0n5/magasin.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (produits) | Terminé | 07/12/2026 |
| 7 | Authentification et rôles | Terminé | 08/12/2026 |
| 8 | Maquettes et retours visuels | En cours | … |
| 9 | Jalon de fin de séance | En cours | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** ETU 1 (harryj0n5) : création du dépôt et accès du second membre. ETU 2 (zenoxys-k) : `.gitignore` et règles de travail. Ensemble : choix du contexte « magasin » et du nom **Tsenako**.

**Difficultés rencontrées :** difficulté à trouver un nom pour le projet.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.5.4)
- [x] Composer installé (version : à relever avec `composer --version` sur l'environnement final)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** L'environnement de chaque membre du binôme était déjà établi, ce qui a facilité l'installation. La version exacte de Composer doit être relevée sur chaque poste avant la remise finale, car la commande n'était pas disponible dans le terminal de vérification actuel.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : squelette
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête HTTP (méthode + URL) au serveur PHP, qui exécute `public/index.php` et démarre FlightPHP. Flight compare l'URL et la méthode aux routes déclarées dans `app/config/routes.php`, applique les middlewares puis appelle le contrôleur correspondant.
Le contrôleur appelle les services et les repositories. Ceux-ci appliquent les règles métier et les requêtes PDO préparées sur SQLite. Enfin, le contrôleur choisit une vue, la rend dans le layout commun et renvoie la réponse HTML ou une redirection au navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Administrateur |
|---|---|---|---|
| Voir la page d'accueil, s'inscrire, se connecter | Oui | Oui | Oui |
| Consulter le tableau de bord et son profil | Non | Oui | Oui |
| Consulter le catalogue de produits | Non | Oui | Oui |
| Créer / modifier / supprimer ses produits (corbeille personnelle) | Non | Oui | Oui |
| Modifier ou supprimer les produits de tous | Non | Non | Oui |
| Gérer les catégories | Non | Non | Oui |
| Purger définitivement (corbeille de tous) | Non | Non | Oui |

Le rôle est limité par `CHECK` à `user` / `admin` : il est attribué côté serveur (défaut `user` à l'inscription) et n'est jamais lu depuis un formulaire. Aucun rôle « gestionnaire » ni gestion de clients n'a été retenu dans l'implémentation finale (voir `app/database/schema.sql`).

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? | PHP fournit `password_hash()` pour produire un hachage adaptatif et `password_verify()` pour vérifier le mot de passe sans le comparer en clair. Les mots de passe ne sont jamais stockés en clair ; un nouvel identifiant de session est créé après connexion. | https://www.php.net/manual/fr/function.password-hash.php ; https://www.php.net/manual/fr/function.password-verify.php |
| Authentification, autorisation et contrôle des droits | L'authentification vérifie l'identité de l'utilisateur, tandis que l'autorisation vérifie ce qu'il peut faire. Tsenako recharge l'utilisateur depuis SQLite, vérifie sa session via `requireUser()` ou `requireAdmin()`, puis contrôle aussi la propriété des produits dans les services. | https://owasp.org/www-project-top-ten/ (A01 Broken Access Control) |
| Comment éviter les injections SQL ? | Toutes les données fournies par l'utilisateur sont transmises à PDO comme paramètres préparés. Les valeurs ne sont jamais concaténées dans une chaîne SQL. | https://www.php.net/manual/fr/pdo.prepared-statements.php |
| Pagination, recherche, filtres et tri côté serveur | Le produit recherche seulement les lignes demandées par la page courante avec `LIMIT` / `OFFSET`. Les critères de recherche, les filtres, le tri et `per_page` sont construits côté repository à partir de paramètres validés. | https://www.php.net/manual/fr/pdostatement.bindparam.php |
| Comment gérer les erreurs 404, 403 et les formulaires ? | Un identifiant absent ou invalide est converti en page 404. Une action réservée à un autre rôle ou utilisateur affiche une page 403. Les formulaires POST utilisent un jeton CSRF, des erreurs par champ et la réaffichage des valeurs saisies. | https://owasp.org/www-community/attacks/csrf ; https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404 |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Entités : `users` (e-mail unique, mot de passe haché, rôle limité par `CHECK` à `user` / `admin`, langue, notifications), `categories` (nom unique), `products` (SKU unique, prix/stock/seuil ≥ 0, catégorie et propriétaire en clé étrangère `ON DELETE RESTRICT`, suppression logique par `deleted_at`), `audit_log` (`user_id` mis à NULL si l'utilisateur est supprimé), `user_tokens` (empreinte SHA-256, expiration), `login_attempts` (e-mail, IP, date, succès), `orders` et `order_items` (ventes et achats), `stock_movements` (traçabilité des variations de stock).
Clés étrangères activées par `PRAGMA foreign_keys = ON` à chaque connexion ; suppression logique pour les produits ; annulation au lieu d'effacement pour les ventes et achats. Pas de table `clients` : le périmètre retenu est le catalogue, les catégories, le stock, les ventes et les achats.
Répartition : ETU 1 : tables principales, script `init_db.php` et connexion PDO. ETU 2 : tables jetons/tentatives, jeu de démonstration `seed.sql` et schéma conceptuel à finaliser.

**Difficultés rencontrées :** La principale difficulté a été de définir des relations cohérentes tout en évitant les suppressions en cascade qui auraient pu effacer des historiques. Les clés `ON DELETE RESTRICT`, `ON DELETE CASCADE` uniquement pour les dépendances directes et `ON DELETE SET NULL` pour les données historiques ont été utilisées selon la règle métier.

---

## Étape 6 : Première entité de bout en bout (produits)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/2026 | ETU 1 |
| Pagination | [x] | 07/12/2026 | ETU 1 |
| Détail | [x] | 07/12/2026 | ETU 1 |
| Page 404 pour un identifiant inexistant | [x] | 07/12/2026 | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | 07/12/2026 | ETU 2 |
| Modification | [x] | 07/12/2026 | ETU 2 |
| Suppression avec confirmation | [x] | 07/12/2026 | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Organisation en couches modèle → repository → service → contrôleur → vue : le SQL reste dans les repositories, les règles métier et la validation dans les services, ce qui permet de séparer clairement les responsabilités. Requêtes PDO préparées partout ; les listes utilisent des jointures pour éviter les requêtes N+1.
Pagination SQL (`LIMIT` / `OFFSET`) avec choix du nombre de lignes par page, recherche, filtres, tri et retour à la dernière page lorsqu'une page demandée est hors limites.
Validation côté serveur : nom 2 à 120 caractères, SKU 2 à 40 en majuscules et unique, description limitée à 1000 caractères, prix/stock/seuil entiers ≥ 0, catégorie existante. Les erreurs sont associées aux champs et les valeurs saisies sont réaffichées.
Identifiant inexistant ou non numérique : exception applicative (`NotFoundException`) convertie en page 404 personnalisée. Une modification ou suppression par un utilisateur qui n'est pas propriétaire produit une page 403, sauf pour l'administrateur.
Suppression en POST après confirmation et avec jeton CSRF ; c'est une suppression logique (`deleted_at`) permettant restauration depuis la corbeille.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07/12/2026 | ETU 2 |
| Connexion avec mot de passe haché | [x] | 07/12/2026 | ETU 2 |
| Déconnexion | [x] | 07/12/2026 | ETU 2 |
| Protection des pages selon le rôle | [x] | 08/12/2026 | ETU 1 |
| Contrôle des droits sur chaque route | [x] | 08/12/2026 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

À effectuer manuellement avant la remise : se connecter avec un utilisateur simple, copier l'identifiant d'un produit appartenant à un autre utilisateur, puis ouvrir les URLs de modification, suppression ou détail réservé. Le code vérifie la propriété dans `ProductService` et renvoie une erreur 403 au propriétaire différent, tandis qu'un administrateur conserve le droit de gérer tous les produits. Le test doit aussi vérifier qu'une catégorie ou une route réservée à l'administrateur retourne 403 pour un utilisateur simple.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Interface responsive avec palette « lagon » bleu-vert, fonds clair/sombre automatique selon `prefers-color-scheme`, police d'affichage Bricolage Grotesque et police de texte Public Sans, polices locales sans ressource externe. Composants réutilisés : cartes/panneaux, tableaux défilants, formulaires, badges de stock, messages flash, boutons primaire/secondaire/danger, lien d'évitement, focus visible et attributs ARIA.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des produits affichée depuis la base

**Adresse du dernier commit :** `b37fe52cea0e1cde249edd4517bdd54496b57768` — « foncionnalité de vente »

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/26 | 1h30 | Étapes 1 à 6 : environnement, base SQLite, produits, formulaire, modification et suppression. | Étapes 7 à 9 : finaliser l'autorisation, les maquettes et le dépôt de remise. | Difficulté initiale à trouver un nom. |
| 08/12/26 | 1h30 | Authentification, rôles, catégories, tableau de bord, profil, ventes, achats, corbeille, sécurité CSRF et interface responsive. | Finaliser les maquettes, le README projet, le schéma dessiné et les tests manuels de sécurité. | Manque de temps et vérification finale sur chaque poste. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Dépôt Git, installation de Flight, schéma cœur métier (`users`, `categories`, `products`, `audit_log`, ventes/achats), `init_db.php`, connexion PDO, entité produits, contrôleurs et services, recherche/filtres/tri, pagination, droits d'accès, CSRF, tableau de bord, corbeille, historique, messages flash, interface responsive et README à finaliser. |
| Membre 2 | `.gitignore` et règles de travail, arborescence des dossiers, tableau des droits, tables jetons/tentatives, schéma dessiné à remettre, `seed.sql`, formulaires produits, inscription, connexion, déconnexion, limite de tentatives, profil, maquettes, CSS, indicateur de chargement et vérification finale. |

---

## Bilan du binôme

**Points réussis :** Architecture FlightPHP en couches, base SQLite créée par script, CRUD des produits, recherche/filtres/tri/pagination, authentification avec mots de passe hachés, contrôle des rôles et de la propriété, catégories, ventes/achats, corbeille, profil, tableau de bord, CSRF, pages 404/403 et interface responsive.

**Difficultés principales du projet :** Organisation du temps, coordination des fonctionnalités entre plusieurs couches, gestion cohérente des suppressions et des relations SQLite, vérification des droits sur toutes les routes et préparation des tests de sécurité.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Le binôme a appliqué le cheminement HTTP complet : route, contrôleur, service, repository SQL préparé, vue et redirection. Les notions de session, hachage, CSRF, rôles, autorisation, validation côté serveur, sorties échappées, suppression logique et pagination ont été mises en pratique.

**Points à reprendre avec l'enseignant :** Faire valider le niveau de sécurité suffisant pour ce projet, notamment les limites de l'émulation de vérification par e-mail, la gestion des jetons, les règles de contrôle d'accès et les choix de suppression/restauration et d'annulation des opérations.
