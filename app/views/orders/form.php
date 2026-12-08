<?php /** @var \\app\\model\\Product[] $products */ ?>
<h1>Nouvelle commande</h1>
<?php if (isset($errors['form'])) { ?><p role="alert"><?= e($errors['form']) ?></p><?php } ?>
<?php if (isset($errors['lines'])) { ?><p role="alert"><?= e($errors['lines']) ?></p><?php } ?>
<?php if (!$products) { ?>
    <p>Aucun produit n’est actuellement disponible.</p>
<?php } else { ?>
    <form method="post" action="/commandes"><?= \app\utils\Csrf::field() ?>
        <p>Indiquez une quantité pour chaque produit à ajouter. Les lignes laissées à zéro seront ignorées.</p>
        <table border="1" cellpadding="4">
            <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Stock</th><th>Quantité</th></tr></thead>
            <tbody><?php foreach ($products as $index => $product) { ?>
                <tr>
                    <td><?= e($product->name) ?><input type="hidden" name="lines[<?= e($index) ?>][product_id]" value="<?= e($product->id) ?>"></td>
                    <td><?= e(money($product->price)) ?></td>
                    <td><?= e($product->stock) ?></td>
                    <td><input aria-label="Quantité pour <?= e($product->name) ?>" name="lines[<?= e($index) ?>][quantity]" type="number" min="0" max="1000000" value="<?= e($old['lines'][$index]['quantity'] ?? '0') ?>"></td>
                </tr>
            <?php } ?></tbody>
        </table>
        <button type="submit">Confirmer la commande</button>
    </form>
<?php } ?>
<p><a href="/commandes">Retour</a></p>
