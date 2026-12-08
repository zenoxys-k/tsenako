<?php /** @var \app\model\Product[] $products */ ?>
<h1>Nouvelle commande</h1>
<?php if (isset($errors['form'])) { ?><p role="alert"><?= e($errors['form']) ?></p><?php } ?>
<?php if (!$products) { ?>
    <p>Aucun produit n’est actuellement disponible.</p>
<?php } else { ?>
    <form method="post" action="/commandes">
        <label for="product_id">Produit</label>
        <select id="product_id" name="product_id" required>
            <?php foreach ($products as $product) { ?>
                <option value="<?= e($product->id) ?>" <?= (string) ($old['product_id'] ?? '') === (string) $product->id ? 'selected' : '' ?>><?= e($product->name) ?> — <?= e(money($product->price)) ?> (stock : <?= e($product->stock) ?>)</option>
            <?php } ?>
        </select>
        <?php if (isset($errors['product_id'])) { ?><p role="alert"><?= e($errors['product_id']) ?></p><?php } ?>
        <label for="quantity">Quantité</label>
        <input id="quantity" name="quantity" type="number" min="1" max="1000000" value="<?= e($old['quantity'] ?? '1') ?>" required>
        <?php if (isset($errors['quantity'])) { ?><p role="alert"><?= e($errors['quantity']) ?></p><?php } ?>
        <button type="submit">Confirmer la commande</button>
    </form>
<?php } ?>
<p><a href="/commandes">Retour</a></p>
