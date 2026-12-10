<h1>Catégories</h1>
<p class="actions"><a class="btn" href="/categories/nouveau">Nouvelle catégorie</a></p>
<?php if (!$categories) { ?>
    <p class="empty">Aucune catégorie. Créez-en une avec « Nouvelle catégorie » : elle est obligatoire pour ajouter un produit.</p>
<?php } ?>
<?php if ($categories) { ?><div class="table-wrap"><table><thead><tr><th>Catégorie</th><th class="num">Produits</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($categories as $c) { ?>
    <tr><th scope="row"><?= e($c->name) ?></th><td class="num"><?= e($c->activeCount) ?></td><td>
        <a href="/categories/<?= e($c->id) ?>/modifier">Modifier</a>
        <a href="/categories/<?= e($c->id) ?>/supprimer">Supprimer</a></td></tr>
<?php } ?>
</tbody></table></div><?php } ?>
