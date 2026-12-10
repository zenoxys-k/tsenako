# Règles de suppression

## Entités

| Entité | Suppression normale | Suppression définitive |
|---|---|---|
| Produit | Logique (`deleted_at`) : propriétaire ou administrateur | Administrateur, depuis la corbeille |
| Catégorie | Logique (`deleted_at`) : administrateur | Administrateur, depuis la corbeille |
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
| Utilisateur → produits, commandes | **Blocage** (au niveau de la base) | clés étrangères |

## Conséquences

- Les listes, les recherches, les menus déroulants et les alertes ignorent les lignes supprimées.
- Une commande déjà passée garde ses lignes et le nom du produit, même si celui-ci est dans la corbeille.
- Annuler une commande rend le stock au produit, même s'il est dans la corbeille.
- La référence (SKU) d'un produit et le nom d'une catégorie restent réservés tant que la ligne est dans la corbeille.

## Base existante

Après la mise à jour du code, lancer une fois `php app/database/init_db.php` (sans `--fresh`, qui efface tout).
La commande ajoute `categories.deleted_at` et conserve les données.
