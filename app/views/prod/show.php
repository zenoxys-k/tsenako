<?php /** @var \app\model\Product $product */ ?>
<h1><?= e($product->name) ?></h1>

<dl>
    <dt>SKU</dt><dd><?= e($product->sku) ?></dd>
    <dt>Description</dt><dd><?= $product->description !== null ? nl2br(e($product->description)) : '—' ?></dd>
    <dt>Prix</dt><dd><?= e(money($product->price)) ?></dd>
    <dt>Stock</dt><dd><?= e($product->stock) ?></dd>
</dl>

<p>
    <a href="/produits">Retour à la liste</a>
    <a href="/produits/<?= e($product->id) ?>/modifier">Modifier</a>
    <a href="/produits/<?= e($product->id) ?>/supprimer">Supprimer</a>
</p>
