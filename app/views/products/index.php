<?php
/**
 * Liste paginée des produits.
 * @var \app\model\Product[] $items
 * @var int $total
 * @var int $page
 * @var int $pages
 */
?>
<h1>Produits</h1>
<p><a href="/produits/nouveau">Nouveau produit</a></p>

<table border="1" cellpadding="4">
    <thead>
        <tr>
            <th>Nom</th>
            <th>SKU</th>
            <th>Prix</th>
            <th>Stock</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $product) { ?>
            <tr>
                <td><a href="/produits/<?= e($product->id) ?>"><?= e($product->name) ?></a></td>
                <td><?= e($product->sku) ?></td>
                <td><?= e(money($product->price)) ?></td>
                <td><?= e($product->stock) ?></td>
                <td>
                    <a href="/produits/<?= e($product->id) ?>/modifier">Modifier</a>
                    <a href="/produits/<?= e($product->id) ?>/supprimer">Supprimer</a>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>

<p>
    <?php if ($page > 1) { ?><a href="/produits?page=<?= e($page - 1) ?>">&laquo; Précédent</a><?php } ?>
    Page <?= e($page) ?> / <?= e($pages) ?> (<?= e($total) ?> produits)
    <?php if ($page < $pages) { ?><a href="/produits?page=<?= e($page + 1) ?>">Suivant &raquo;</a><?php } ?>
</p>
