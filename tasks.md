# Base App — Tâches et répartition du binôme

> Application web de gestion de catalogue et de stock, développée en PHP, FlightPHP v3 et SQLite (PDO). Cette liste reprend le périmètre décrit dans la présentation du projet et tient compte du suivi `Flightphp-Avancement-20260712.md`.
>
> **Périmètre retenu :** utilisateurs et rôles `user` / `admin`, catégories, produits, stock, corbeille, audit, tableau de bord et profil. La gestion des clients, les rôles « gestionnaire », les ventes, commandes, fournisseurs et mouvements de stock ne font pas partie du modèle décrit.

| Sigle | Membre | Identifiant | Dominante |
|---|---|---|---|
| **M1** | ETU 1 (ETU003922) | harryj0n5 | Base de données, logique métier, accès et sécurité |
| **M2** | ETU 2 (ETU004145) | zenoxys-k | Authentification, vues et interface |

Règle de travail : associer les tâches à des branches et commits lisibles, les relire à deux, puis reporter les statuts dans ce fichier et dans le journal d'avancement. Les tâches marquées terminées dans le suivi initial doivent être confirmées par les livrables correspondants avant d'être considérées comme livrées dans l'application.

## État de départ constaté dans le dépôt

Le dépôt contient le squelette FlightPHP, les modèles du domaine, le schéma SQLite, les données de démonstration et le script `init_db.php`. Les routes web présentes sont encore celles du squelette (accueil générique, test SQLite et API d'exemple). Les repositories, services, contrôleurs métier, vues métier, ressources CSS/JS et parcours d'authentification décrits dans la présentation ne sont pas encore présents dans l'arborescence. En conséquence, les fonctionnalités de l'application restent à réaliser ou à raccorder, même lorsque leur conception ou leur base de données existe déjà.

---

## A — Préparation et socle (étapes 1 à 5 du suivi)

| ID | Tâche / livrable | Resp. | État à confirmer |
|---|---|---|---|
| A1 | Valider le contexte magasin et le nom du projet, harmoniser « Base App » / « magasin » dans les documents | M1 + M2 | En cours |
| A2 | Dépôt Git partagé, `.gitignore` et règles de contribution | M1 + M2 | À confirmer |
| A3 | Vérifier PHP, Composer et `pdo_sqlite` sur les deux postes ; noter les versions réelles | M1 + M2 | À confirmer |
| A4 | Installer FlightPHP et conserver le squelette robuste | M1 | Présent, à confirmer sur installation propre |
| A5 | Définir l'arborescence cible et le flux requête → route → contrôleur → service/repository → vue | M2 | Partiellement présent |
| A6 | Définir les rôles et droits effectifs : visiteur, utilisateur, administrateur | M1 + M2 | Conception présente, vérifier cohérence dans le suivi |
| A7 | Définir le modèle SQLite : `users`, `user_tokens`, `login_attempts`, `categories`, `products`, `audit_log` | M1 + M2 | Schéma présent |
| A8 | Préparer les données de démonstration : comptes user/admin, catégories, produits, cas de stock et corbeille | M2 | Seed présent |
| A9 | Initialiser SQLite depuis `schema.sql` / `seed.sql`, activer les clés étrangères et valider PDO | M1 | Script présent, exécution à confirmer |
| A10 | Remplacer les routes de démonstration par la page d'accueil Base App et organiser les routes métier | M1 + M2 | À faire |
| A11 | Compléter le README applicatif avec installation, lancement et comptes de démo | M1 | À faire / à confirmer |

---

## B — Comptes et sécurité

| ID | Tâche / livrable | Resp. | État |
|---|---|---|---|
| B1 | Inscription et connexion avec validation, `password_hash` / `password_verify` et message d'échec neutre | M2 | À faire |
| B2 | Déconnexion en POST et régénération de session après connexion | M2 | À faire |
| B3 | Limitation des échecs de connexion : cinq échecs sur quinze minutes par e-mail et IP | M2 | À faire |
| B4 | Middleware d'authentification et mémorisation d'une destination interne sûre | M1 | À faire |
| B5 | Middleware admin ; rôles assignés côté serveur et rechargés depuis la base | M1 | À faire |
| B6 | Protection CSRF sur tous les formulaires de mutation | M1 | À faire |
| B7 | Réinitialisation du mot de passe et vérification d'e-mail par jeton haché, à usage unique et à expiration | M2 | À faire |
| B8 | Simuler l'envoi d'e-mails dans `app/log/mail.log` et documenter cette limite | M2 | À faire |
| B9 | Middleware d'en-têtes de sécurité avec nonce CSP et autres en-têtes HTTP | M1 | Présent sous forme de middleware, intégration à vérifier |
| B10 | Vérifier les droits au niveau des services pour chaque action sensible | M1 | À faire |

---

## C — Catalogue, catégories et corbeille

| ID | Tâche / livrable | Resp. | État |
|---|---|---|---|
| C1 | Créer repositories pour utilisateurs, jetons, tentatives, catégories, produits et audit | M1 | À faire |
| C2 | Créer services et règles métier correspondants, transactions pour écriture produit + audit | M1 | À faire |
| C3 | Produits : création et édition avec validation du nom, SKU, description, prix, quantité, seuil et catégorie | M1 + M2 | À faire |
| C4 | Liste produit : recherche, filtres, tri, pagination SQL et jointures utiles | M1 | À faire |
| C5 | Détail produit : catégorie, propriétaire, statut de stock et historique d'audit | M1 + M2 | À faire |
| C6 | Statut dérivé : rupture si stock nul, faible si stock ≤ seuil, normal sinon | M1 | À faire |
| C7 | Autoriser l'utilisateur à gérer ses produits ; autoriser l'admin selon les règles définies | M1 | À faire |
| C8 | Catégories : consultation et gestion réservées à l'admin ; empêcher la suppression si utilisée | M1 + M2 | À faire |
| C9 | Suppression logique, corbeille filtrée par propriétaire pour user et globale pour admin | M1 + M2 | À faire |
| C10 | Restaurer et purger un produit ; réserver la purge aux droits admin selon les routes | M1 | À faire |
| C11 | Enregistrer création, modification, suppression, restauration et purge dans `audit_log` | M1 | À faire |
| C12 | Créer les vues catalogue, formulaires, détail, catégories et corbeille dans le layout partagé | M2 | À faire |

---

## D — Tableau de bord, profil et interface

| ID | Tâche / livrable | Resp. | État |
|---|---|---|---|
| D1 | Tableau de bord : indicateurs, répartition, période, alertes de stock et raccourcis | M1 + M2 | À faire |
| D2 | Faire correspondre les filtres et totaux du tableau de bord à ceux du catalogue | M1 | À faire |
| D3 | Profil : informations personnelles, changement de mot de passe avec ancien mot de passe | M2 | À faire |
| D4 | Préférences langue `fr` / `en`, notifications ; rôle non modifiable par l'utilisateur | M2 | À faire |
| D5 | Changement d'e-mail suivi d'une nouvelle vérification | M2 | À faire |
| D6 | Layout, navigation selon le rôle, fil d'Ariane, page 404 et états vides | M2 | À faire |
| D7 | Messages flash et erreurs de formulaire avec restitution des valeurs saisies | M2 | À faire |
| D8 | CSS responsive, tableaux défilants, formulaires, focus visible et lien d'évitement | M2 | À faire |
| D9 | JavaScript d'amélioration : confirmation, indicateur de chargement et prévention du double envoi | M2 | À faire |
| D10 | Accessibilité des tableaux et composants : libellés, ARIA et navigation clavier | M2 | À faire |

---

## E — Vérification et livraison

| ID | Tâche / livrable | Resp. | État |
|---|---|---|---|
| E1 | Parcours visiteur : accueil, inscription, connexion, déconnexion et vérification e-mail | M1 + M2 | À faire |
| E2 | Parcours user : catalogue, droits propriétaire, profil et corbeille personnelle | M1 + M2 | À faire |
| E3 | Parcours admin : catégories, gestion globale et purge autorisée | M1 + M2 | À faire |
| E4 | Vérifier erreurs 404/403, CSRF, validation serveur, échappement des sorties et redirections | M1 + M2 | À faire |
| E5 | Repartir d'une installation propre avec `init_db.php --fresh`, installer Composer et lancer le serveur | M1 + M2 | À faire |
| E6 | Mettre à jour README, suivi d'avancement, bilan, dates et référence du commit | M1 + M2 | À faire |

---

## Répartition synthétique

- **M1 — harryj0n5 :** schéma et initialisation SQLite, repositories, services, règles métier, permissions, middlewares, opérations transactionnelles et audit.
- **M2 — zenoxys-k :** parcours d'authentification et de profil, vues PHP, layout, CSS/JavaScript, messages et ergonomie.
- **Ensemble :** décisions de périmètre, intégration des routes, vérification des parcours et mise à jour du suivi.

## Définition de « terminé »

Une tâche est cochée après vérification du livrable dans le dépôt et de son intégration. Les mutations sont protégées par POST et CSRF ; les contrôles d'autorisation et validations sont côté serveur ; les requêtes utilisent des paramètres PDO ; les sorties HTML sont échappées. Le statut du suivi doit refléter ce qui fonctionne réellement, en distinguant conception, code présent et fonctionnalité utilisable.
