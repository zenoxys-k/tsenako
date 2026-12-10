<h1>Corbeille</h1>
<?php if (!$items) { ?><p class="empty">La corbeille est vide. Les produits que vous supprimez apparaissent ici et peuvent être restaurés. <a href="/produits">Voir les produits</a></p><?php } ?>
<?php foreach ($items as $p) { ?>
    <p><?= e($p->name) ?> (<?= e($p->sku) ?>)</p>
    <?php foreach (['restaurer' => 'Restaurer'] + ($currentUser->isAdmin() ? ['purger' => 'Supprimer définitivement'] : []) as $a => $label) { ?>
        <form method="post" action="/corbeille/<?= e($p->id) ?>/<?= $a ?>" style="display:inline"<?= $a === 'purger' ? ' onsubmit="return confirm(\'Supprimer définitivement ?\')"' : '' ?>>
            <?= \app\utils\Csrf::field() ?><button><?= $label ?></button>
        </form>
    <?php } ?>
<?php } ?>
<?php if ($page > 1) { ?><a href="?page=<?= $page - 1 ?>">Précédent</a><?php } ?>
<?php if ($page < $pages) { ?><a href="?page=<?= $page + 1 ?>">Suivant</a><?php } ?>
