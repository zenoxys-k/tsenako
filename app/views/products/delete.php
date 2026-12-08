<?php /** @var \app\model\Product $product */ ?>
<h1>Supprimer le produit</h1>
<p>Voulez-vous vraiment supprimer <strong><?= e($product->name) ?></strong> (<?= e($product->sku) ?>) ? Cette action est définitive.</p>

<!-- La suppression se fait en POST, jamais en GET -->
<form method="post" action="/produits/<?= e($product->id) ?>/supprimer">
    <button type="submit">Oui, supprimer</button>
    <a href="/produits/<?= e($product->id) ?>">Annuler</a>
</form>
