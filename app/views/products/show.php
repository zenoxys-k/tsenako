<?php
/**
 * Détail d'un produit : informations, données liées, actions, historique.
 * @var \app\model\Product $product
 * @var \app\model\AuditEntry[] $history
 * @var \app\model\StockMovement[] $movements  variations de stock (ventes, achats, corrections)
 * @var string $listUrl  liste avec la recherche et les filtres de l'utilisateur
 */
?>
<h1><?= e($product->name) ?></h1>

<dl class="details panel">
    <dt>SKU</dt><dd><?= e($product->sku) ?></dd>
    <dt>Catégorie</dt><dd><a href="<?= e(query_url('/produits', ['category' => $product->categoryId])) ?>"><?= e($product->categoryName) ?></a></dd>
    <dt>Description</dt><dd><?= $product->description !== null ? nl2br(e($product->description)) : '—' ?></dd>
    <dt>Prix</dt><dd><?= e(money($product->price)) ?></dd>
    <dt>Stock</dt><dd><?= e($product->stock) ?> (seuil d'alerte : <?= e($product->minStock) ?>) <?php include __DIR__ . '/_badge.php'; ?></dd>
    <dt>Propriétaire</dt><dd><?= e($product->ownerName) ?></dd>
    <dt>Créé le</dt><dd><?= e(date_fr($product->createdAt)) ?></dd>
    <dt>Modifié le</dt><dd><?= e(date_fr($product->updatedAt)) ?></dd>
</dl>

<p class="actions">
    <a class="btn btn-secondary" href="<?= e($listUrl) ?>">Retour à la liste</a>
    <?php if ($product->stock > 0) { ?><a class="btn" href="/commandes/nouvelle">Commander</a><?php } ?>
    <?php if ($product->isEditableBy($currentUser)) { ?>
        <a class="btn btn-secondary" href="/produits/<?= e($product->id) ?>/modifier">Modifier</a>
        <a class="btn btn-danger" href="/produits/<?= e($product->id) ?>/supprimer">Supprimer</a>
    <?php } ?>
</p>

<section class="panel" aria-labelledby="t-stock">
    <h2 id="t-stock">Mouvements de stock</h2>
    <?php if (!$movements) { ?>
        <p>Aucun mouvement enregistré : le stock n'a pas encore bougé depuis la mise en place du suivi.</p>
    <?php } else { ?>
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Derniers mouvements de stock de ce produit</caption>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Type</th>
                        <th scope="col" class="num">Variation</th>
                        <th scope="col" class="num">Stock après</th>
                        <th scope="col">Par</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movements as $move) { ?>
                        <tr>
                            <td><?= e(date_fr($move->createdAt)) ?></td>
                            <td>
                                <?php if ($move->orderUrl() !== null) { ?><a href="<?= e($move->orderUrl()) ?>"><?= e($move->label()) ?></a><?php } else { ?><?= e($move->label()) ?><?php } ?>
                            </td>
                            <td class="num"><?= $move->quantity > 0 ? '+' : '' ?><?= e($move->quantity) ?></td>
                            <td class="num"><?= e($move->stockAfter) ?></td>
                            <td><?= e($move->userName ?? '—') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <p><small>Les 20 derniers mouvements. Le lien « Vente » ou « Achat » ouvre l'opération concernée (visible seulement par son auteur et les administrateurs).</small></p>
    <?php } ?>
</section>

<section class="panel" aria-labelledby="t-history">
    <h2 id="t-history">Historique</h2>
    <?php if (!$history) { ?>
        <p>Aucune action enregistrée pour ce produit.</p>
    <?php } else { ?>
        <ul class="history">
            <?php foreach ($history as $entry) { ?>
                <li>
                    <strong><?= e($entry->actionLabel()) ?></strong>
                    par <?= e($entry->userName ?? 'un utilisateur supprimé') ?>
                    <small><?= e(date_fr($entry->createdAt)) ?></small>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</section>
