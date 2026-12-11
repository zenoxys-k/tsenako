<h1>Corbeille</h1>
<?php if (!$items && !$categories) { ?><p class="empty">La corbeille est vide. Les produits que vous supprimez apparaissent ici et peuvent être restaurés. <a href="/produits">Voir les produits</a></p><?php } ?>
<?php if ($items && $currentUser->isAdmin()) { ?><h2>Produits</h2><?php } ?>
<?php foreach ($items as $p) { ?>
    <p><?= e($p->name) ?> (<?= e($p->sku) ?>)</p>
    <?php foreach (['restaurer' => 'Restaurer'] + ($currentUser->isAdmin() ? ['purger' => 'Supprimer définitivement'] : []) as $a => $label) { ?>
        <form method="post" action="/corbeille/<?= e($p->id) ?>/<?= $a ?>" style="display:inline"<?= $a === 'purger' ? ' onsubmit="return confirm(\'Supprimer définitivement ?\')"' : '' ?>>
            <?= \app\utils\Csrf::field() ?><button class="btn btn-secondary"><?= $label ?></button>
        </form>
    <?php } ?>
<?php } ?>
<?php if ($page > 1) { ?><a href="?page=<?= $page - 1 ?>">Précédent</a><?php } ?>
<?php if ($page < $pages) { ?><a href="?page=<?= $page + 1 ?>">Suivant</a><?php } ?>
<?php if ($categories) { /* liste vide pour un non-administrateur */ ?>
    <h2>Catégories</h2>
    <?php foreach ($categories as $c) { ?>
        <p><?= e($c->name) ?></p>
        <?php foreach (['restaurer' => 'Restaurer', 'purger' => 'Supprimer définitivement'] as $a => $label) { ?>
            <form method="post" action="/corbeille/categories/<?= e($c->id) ?>/<?= $a ?>" style="display:inline"<?= $a === 'purger' ? ' onsubmit="return confirm(\'Supprimer définitivement ?\')"' : '' ?>>
                <?= \app\utils\Csrf::field() ?><button class="btn btn-secondary"><?= $label ?></button>
            </form>
        <?php } ?>
    <?php } ?>
<?php } ?>
