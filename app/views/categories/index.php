<h1><?= e(t('Catégories', 'Categories')) ?></h1>
<p class="actions"><a class="btn" href="/categories/nouveau"><?= e(t('Nouvelle catégorie', 'New category')) ?></a></p>
<?php if (!$categories) { ?>
    <p class="empty"><?= e(t('Aucune catégorie. Créez-en une avec « Nouvelle catégorie » : elle est obligatoire pour ajouter un produit.', 'There are no categories. Create one with “New category”; a category is required to add a product.')) ?></p>
<?php } ?>
<?php if ($categories) { ?><div class="table-wrap"><table><thead><tr><th><?= e(t('Catégorie', 'Category')) ?></th><th class="num"><?= e(t('Produits', 'Products')) ?></th><th><?= e(t('Actions', 'Actions')) ?></th></tr></thead><tbody>
<?php foreach ($categories as $c) { ?>
    <tr><th scope="row"><?= e($c->name) ?></th><td class="num"><?= e($c->activeCount) ?></td><td>
        <a href="/categories/<?= e($c->id) ?>/modifier"><?= e(t('Modifier', 'Edit')) ?></a>
        <a href="/categories/<?= e($c->id) ?>/supprimer"><?= e(t('Supprimer', 'Delete')) ?></a></td></tr>
<?php } ?>
</tbody></table></div><?php } ?>
