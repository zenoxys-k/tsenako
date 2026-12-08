<h1>Supprimer « <?= e($category->name) ?> » ?</h1>
<?php foreach ($errors as $m) { ?><p><strong><?= e($m) ?></strong></p><?php } ?>
<form method="post" action="/categories/<?= e($category->id) ?>/supprimer">
    <?= \app\utils\Csrf::field() ?><button>Confirmer</button> <a href="/categories">Annuler</a>
</form>
