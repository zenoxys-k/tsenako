<?php /** @var \app\model\Customer $customer */ /** @var array $errors */ ?>
<h1>Supprimer le client</h1>
<div class="panel confirm">
<?php foreach ($errors as $m) { ?><p class="error" role="alert"><strong><?= e($m) ?></strong></p><?php } ?>
<?php if (!$customer->isDeletable()) { ?>
    <p><strong><?= e($customer->name) ?></strong> a <?= e($customer->orderCount) ?> commande(s) : la suppression est impossible. Les commandes ne sont jamais effacées.</p>
    <a class="btn btn-secondary" href="/clients">Retour aux clients</a>
<?php } else { ?>
    <p>Voulez-vous vraiment supprimer <strong><?= e($customer->name) ?></strong> ?</p>
    <p><small>Ce client n’a aucune commande. La suppression est définitive.</small></p>
    <form method="post" action="/clients/<?= e($customer->id) ?>/supprimer" data-loading="Suppression…">
        <?= \app\utils\Csrf::field() ?>
        <button type="submit" class="btn btn-danger">Oui, supprimer</button>
        <a class="btn btn-secondary" href="/clients">Annuler</a>
    </form>
<?php } ?>
</div>
