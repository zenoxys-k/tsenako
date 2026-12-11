# Maquettes fonctionnelles

Ces dessins sont des schémas d'écran, pas des captures d'écran ni une spécification au pixel près. Les libellés suivent les vues PHP du projet.

## Catalogue des produits

```text
+-----------------------------------------------------------------------+
| TSENAKO      Accueil  Produits  Catégories*  Commandes  Profil        |
+-----------------------------------------------------------------------+
| Produits                                      [+ Nouveau produit]     |
| Gérez le catalogue et repérez les stocks à réapprovisionner.          |
|                                                                       |
| [Rechercher nom ou SKU...] [Catégorie v] [Stock v] [Trier v] [Filtrer]|
|                                                                       |
| Produit            SKU         Catégorie   Prix       Stock  Actions  |
| Ordinateur 15"     PRD-001     Général     150 000 Ar  3 ⚠   Voir ... |
| Souris sans fil    PRD-002     Général      12 000 Ar  2 ⚠   Voir ... |
| Clavier mécanique  PRD-003     Général       5 000 Ar  8     Voir ... |
|                                                                       |
|                         ‹ Page précédente   1 / 4   Page suivante ›  |
+-----------------------------------------------------------------------+
* Catégories et actions administrateur selon le rôle.
```

## Tableau de bord

```text
+-----------------------------------------------------------------------+
| TSENAKO      Accueil  Produits  Commandes  Profil                      |
+-----------------------------------------------------------------------+
| Tableau de bord                         Période : [30 derniers jours v]|
|                                                                       |
| [Commandes]       [Chiffre d'affaires]       [En attente]              |
|       8                1 245 000 Ar                  2                  |
|                                                                       |
| Évolution des ventes                                                  |
|  Ar  |                 •      •                                        |
|      |       •    •          •                                         |
|      +------------------------------------------------------           |
|           01/12       05/12       10/12       15/12                    |
|                                                                       |
| Alertes de stock                         Raccourcis                    |
| • Souris sans fil — stock faible         [Voir produits]              |
| • Ramette papier — rupture               [Nouvelle commande]           |
+-----------------------------------------------------------------------+
```

## Détail d'un produit

```text
+-----------------------------------------------------------------------+
| Accueil / Produits / Ordinateur portable 15"                          |
+-----------------------------------------------------------------------+
| Ordinateur portable 15"                     [Modifier] [Supprimer]   |
| Référence : PRD-001 · Catégorie : Général                              |
|                                                                       |
| Prix                           Stock actuel                            |
| 150 000 Ar                     3 unités · Stock faible                 |
| Seuil d'alerte : 5                                                    |
|                                                                       |
| Description                                                           |
| Produit de démonstration : Ordinateur portable 15".                   |
|                                                                       |
| Historique du stock                                                   |
| Date             Mouvement          Variation      Stock après        |
| 08/12/2026       Création           +3             3                  |
+-----------------------------------------------------------------------+
```

## Formulaire produit

```text
+----------------------------------- Nouveau produit -------------------+
| Nom *             [________________________________________________]  |
| Référence (SKU) * [____________________]  Catégorie * [Général v]     |
| Prix (Ar) *       [____________________]  Stock *     [__________]   |
| Seuil d'alerte *  [____________________]                               |
| Description       [________________________________________________]  |
|                   [________________________________________________]  |
|                                                                       |
|                                      [Annuler] [Enregistrer produit]  |
+-----------------------------------------------------------------------+
```

