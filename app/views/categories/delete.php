<h1>Supprimer « <?= e($category->name) ?> » ?</h1>
<?php foreach ($errors as $m) { ?><p class="error" role="alert"><strong><?= e($m) ?></strong></p><?php } ?>
<p>La catégorie est placée dans la corbeille : vous pourrez la restaurer.</p>
<form method="post" action="/categories/<?= e($category->id) ?>/supprimer">
    <?= \app\utils\Csrf::field() ?><button class="btn btn-danger">Supprimer</button> <a class="btn btn-secondary" href="/categories">Annuler</a>
</form>
