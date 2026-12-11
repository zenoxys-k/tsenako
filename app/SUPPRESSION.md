# Règles de suppression

## Entités

| Entité | Suppression normale | Suppression définitive |
|---|---|---|
| Produit | Logique (`deleted_at`) : propriétaire ou administrateur | Administrateur, depuis la corbeille |
| Catégorie | Logique (`deleted_at`) : administrateur | Administrateur, depuis la corbeille |
| Client | Suppression définitive de la fiche, avec confirmation, **seulement s'il n'a aucune commande** : propriétaire ou administrateur | Aucune autre |
| Commande | Jamais supprimée : elle est **annulée** (statut `cancelled`), le stock revient | Aucune |
| Utilisateur | Aucune fonction de suppression | Aucune |

Les jetons (`user_tokens`) et les échecs de connexion (`login_attempts`) sont des données techniques :
ils sont effacés directement, sans corbeille.

## Données liées

| Lien | Règle | Appliquée par |
|---|---|---|
| Catégorie → produits | **Blocage** : pas de suppression (ni logique ni définitive) tant qu'un produit, même dans la corbeille, l'utilise | `CategoryService`, clé étrangère `RESTRICT` |
| Produit → lignes de commande | Suppression logique autorisée, **blocage** de la suppression définitive | `ProductService::purge`, clé étrangère |
| Produit → mouvements de stock | **Cascade** à la suppression définitive | `ON DELETE CASCADE` |
| Produit, catégorie → journal (`audit_log`) | **Conservé** après la suppression définitive | pas de clé étrangère |
| Client → commandes | **Blocage** : pas de suppression tant qu'une commande l'utilise (les commandes ne sont jamais effacées) | `CustomerService`, clé étrangère `RESTRICT` |
| Utilisateur → produits, commandes, clients | **Blocage** (au niveau de la base) | clés étrangères |

## Conséquences

- Les listes, les recherches, les menus déroulants et les alertes ignorent les lignes supprimées.
- Une commande déjà passée garde ses lignes et le nom du produit, même si celui-ci est dans la corbeille.
- Annuler une commande rend le stock au produit, même s'il est dans la corbeille.
- La référence (SKU) d'un produit et le nom d'une catégorie restent réservés tant que la ligne est dans la corbeille.

## Base existante

La colonne `categories.deleted_at`, la table `customers` et la colonne `orders.customer_id` sont ajoutées
automatiquement à la première requête (`database/upgrade.php`). Les commandes déjà passées gardent
`customer_id` vide (affichées « — »). Les données sont conservées ; aucune commande n'est à lancer.
