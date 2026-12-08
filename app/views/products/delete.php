<h1>Supprimer le produit</h1>
<div class="panel confirm">
<p>Voulez-vous vraiment supprimer <strong><?= e($product->name) ?></strong> (<?= e($product->sku) ?>) ?</p>
<p><small>Le produit est déplacé dans la corbeille : vous pourrez le restaurer depuis <a href="/corbeille">la corbeille</a>.<?php if ($currentUser->isAdmin()) { ?> Seul un administrateur peut ensuite le supprimer définitivement.<?php } ?></small></p>

<!-- La suppression se fait en POST avec jeton CSRF, jamais en GET -->
<form method="post" action="/produits/<?= e($product->id) ?>/supprimer" data-loading="Suppression…">
    <?= \app\utils\Csrf::field() ?>
    <button type="submit" class="btn btn-danger">Oui, mettre à la corbeille</button>
    <a class="btn btn-secondary" href="/produits/<?= e($product->id) ?>">Annuler</a>
</form>
</div>
