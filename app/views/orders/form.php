<h1>Nouvelle commande</h1>
<?php if (isset($errors['form'])) { ?><p role="alert"><?= e($errors['form']) ?></p><?php } ?>
<?php if (isset($errors['lines'])) { ?><p role="alert"><?= e($errors['lines']) ?></p><?php } ?>
<?php if ($errors) { ?><p role="alert">La commande n’a pas été enregistrée. Corrigez les erreurs signalées.</p><?php } ?>
<?php if (!$products) { ?>
    <p>Aucun produit n’est actuellement disponible.</p>
<?php } else { ?>
    <form method="post" action="/commandes"><?= \app\utils\Csrf::field() ?>
        <p>Indiquez une quantité pour chaque produit à ajouter. Les lignes laissées à zéro seront ignorées.</p>
        <table border="1" cellpadding="4">
            <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Stock</th><th>Quantité</th></tr></thead>
            <tbody><?php foreach ($products as $product) { ?>
                <tr>
                    <td><?= e($product->name) ?><input type="hidden" name="lines[<?= e($product->id) ?>][product_id]" value="<?= e($product->id) ?>"></td>
                    <td><?= e(money($product->price)) ?></td>
                    <td><?= e($product->stock) ?></td>
                    <td><input aria-label="Quantité pour <?= e($product->name) ?>" name="lines[<?= e($product->id) ?>][quantity]" type="number" min="0" max="<?= e(min($product->stock, 999999)) ?>" step="1" value="<?= e($old['lines'][$product->id]['quantity'] ?? '0') ?>"><?php if (isset($errors['qty_' . $product->id])) { ?><br><strong role="alert"><?= e($errors['qty_' . $product->id]) ?></strong><?php } ?></td>
                </tr>
            <?php } ?></tbody>
        </table>
        <button type="submit">Confirmer la commande</button>
    </form>
<?php } ?>
<p><a href="/commandes">Retour</a></p>
<p>Une commande commence en brouillon. Vous pourrez ensuite ajouter chaque produit séparément depuis son détail.</p>
<form method="post" action="/commandes"><?= \\app\\utils\\Csrf::field() ?><button type="submit">Créer le brouillon</button></form>
<p><a href="/commandes">Retour à mes commandes</a></p>
