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

## Restauration

**Règle : on restaure uniquement l'élément choisi, sans cascade.** Ses données liées sont restées
en place pendant son séjour dans la corbeille.

| Élément restauré | Données liées |
|---|---|
| Produit | Retrouve sa catégorie, son stock, sa référence et son propriétaire. Les lignes de commande et les mouvements de stock n'ont pas bougé. |
| Catégorie | Aucun produit à restaurer : une catégorie utilisée, même par un produit de la corbeille, ne peut pas être supprimée. |

Un produit restauré ne peut donc pas pointer vers une catégorie supprimée.

## Base existante

La colonne `categories.deleted_at` est ajoutée automatiquement à la première requête
(`database/upgrade.php`). Les données sont conservées ; aucune commande n'est à lancer.
