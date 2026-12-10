<h1>Catégories</h1>
<p><a href="/categories/nouveau">Nouvelle catégorie</a></p>
<?php if (!$categories) { ?>
    <p class="empty">Aucune catégorie. Créez-en une avec « Nouvelle catégorie » : elle est obligatoire pour ajouter un produit.</p>
<?php } ?>
<ul>
<?php foreach ($categories as $c) { ?>
    <li><?= e($c->name) ?> (<?= e($c->productCount) ?>)
        <a href="/categories/<?= e($c->id) ?>/modifier">Modifier</a>
        <a href="/categories/<?= e($c->id) ?>/supprimer">Supprimer</a></li>
<?php } ?>
</ul>
