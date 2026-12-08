<?php
/**
 * Liste des produits : recherche, filtres, tri sur toute la liste, pagination.
 * @var \app\model\Product[]      $items
 * @var \app\model\ProductFilter  $filter
 * @var array                     $categories
 * @var int $total @var int $page @var int $pages
 */
$labels = ['out' => 'Rupture', 'low' => 'Stock faible', 'ok' => 'Disponible', 'alert' => 'En alerte (rupture ou faible)'];

/** En-tête de colonne triable : un clic trie TOUTE la liste (pas seulement la page affichée). */
$sortHeader = static function (string $key, string $label, string $class = '') use ($filter): void {
    $active = $filter->sort === $key;
    $next = $active && $filter->direction === 'asc' ? 'desc' : 'asc';
    $aria = $active ? ($filter->direction === 'asc' ? 'ascending' : 'descending') : 'none';
    $url = query_url('/produits', $filter->toQuery(['sort' => $key, 'dir' => $next, 'page' => 1]));
    echo '<th scope="col"' . ($class ? ' class="' . $class . '"' : '') . ' aria-sort="' . $aria . '">'
        . '<a class="th-sort" href="' . e($url) . '">' . e($label)
        . '<span class="sort-mark" aria-hidden="true">' . ($active ? ($filter->direction === 'asc' ? '▲' : '▼') : '') . '</span></a></th>';
};
$pageUrl = static function (int $n) use ($filter): string {
    return query_url('/produits', $filter->toQuery(['page' => $n]));
};
?>
<div class="page-head">
    <div>
        <h1>Produits</h1>
        <p class="lede"><?= e($total) ?> produit(s)<?= $filter->isFiltered() ? ' correspondant à votre recherche' : ' dans le catalogue' ?></p>
    </div>
    <p class="actions">
        <a class="btn" href="/produits/nouveau">Nouveau produit</a>
        <a class="btn btn-secondary" href="/corbeille">Corbeille</a>
    </p>
</div>

<!-- Recherche et filtres : formulaire GET, donc l'adresse de la page contient la recherche (partageable, conservée au retour) -->
<form class="filters" method="get" action="/produits" role="search" aria-label="Rechercher et filtrer les produits">
    <div class="field">
        <label for="q">Rechercher</label>
        <input id="q" name="q" type="search" value="<?= e($filter->search) ?>" maxlength="100" placeholder="Nom, SKU ou catégorie">
    </div>
    <div class="field">
        <label for="category">Catégorie</label>
        <select id="category" name="category">
            <option value="">Toutes</option>
            <?php foreach ($categories as $category) { ?>
                <option value="<?= e($category['id']) ?>" <?= $filter->categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="field">
        <label for="stock">Stock</label>
        <select id="stock" name="stock">
            <option value="">Tous</option>
            <?php foreach ($labels as $value => $label) { ?>
                <option value="<?= e($value) ?>" <?= $filter->stockStatus === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="field">
        <label for="per_page">Par page</label>
        <select id="per_page" name="per_page">
            <?php foreach (\app\model\ProductFilter::PER_PAGE_OPTIONS as $n) { ?>
                <option value="<?= e($n) ?>" <?= $filter->perPage === $n ? 'selected' : '' ?>><?= e($n) ?></option>
            <?php } ?>
        </select>
    </div>
    <label class="check"><input type="checkbox" name="mine" value="1" <?= $filter->mine ? 'checked' : '' ?>> Mes produits</label>
    <!-- Le tri en cours est conservé quand on relance la recherche -->
    <input type="hidden" name="sort" value="<?= e($filter->sort) ?>">
    <input type="hidden" name="dir" value="<?= e($filter->direction) ?>">
    <button type="submit" class="btn">Appliquer</button>
    <?php if ($filter->isFiltered()) { ?><a class="btn btn-secondary" href="/produits">Réinitialiser</a><?php } ?>
</form>

<?php if (!$items) { ?>
    <!-- État « liste vide » : le message dit pourquoi et ce qu'on peut faire -->
    <div class="empty">
        <?php if ($filter->isFiltered()) { ?>
            <p>Aucun produit ne correspond à votre recherche.</p>
            <a class="btn" href="/produits">Effacer les filtres</a>
        <?php } else { ?>
            <p>Aucun produit pour le moment.</p>
            <a class="btn" href="/produits/nouveau">Ajouter le premier produit</a>
        <?php } ?>
    </div>
<?php } else { ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Liste des produits (<?= e($total) ?> au total), page <?= e($page) ?> sur <?= e($pages) ?></caption>
            <thead>
                <tr>
                    <?php $sortHeader('name', 'Nom'); ?>
                    <?php $sortHeader('sku', 'SKU'); ?>
                    <?php $sortHeader('category', 'Catégorie'); ?>
                    <?php $sortHeader('price', 'Prix', 'num'); ?>
                    <?php $sortHeader('stock', 'Stock', 'num'); ?>
                    <th scope="col">Statut</th>
                    <th scope="col">Propriétaire</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $product) { ?>
                    <tr class="row-<?= e($product->stockStatus()) ?>">
                        <th scope="row"><a href="/produits/<?= e($product->id) ?>"><?= e($product->name) ?></a></th>
                        <td class="sku"><?= e($product->sku) ?></td>
                        <td><?= e($product->categoryName) ?></td>
                        <td class="num"><?= e(money($product->price)) ?></td>
                        <td class="num"><?= e($product->stock) ?></td>
                        <td><?php include __DIR__ . '/_badge.php'; ?></td>
                        <td><?= e($product->ownerName) ?></td>
                        <td>
                            <!-- Modifier / supprimer : propriétaire ou administrateur seulement -->
                            <?php if ($product->isEditableBy($currentUser)) { ?>
                                <a href="/produits/<?= e($product->id) ?>/modifier">Modifier</a>
                                <a href="/produits/<?= e($product->id) ?>/supprimer">Supprimer</a>
                            <?php } else { ?>
                                <span aria-label="Aucune action disponible">—</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1) { ?><a href="<?= e($pageUrl($page - 1)) ?>">&laquo; Précédent</a><?php } ?>
        <span>Page <?= e($page) ?> / <?= e($pages) ?> (<?= e($total) ?> produits)</span>
        <?php if ($page < $pages) { ?><a href="<?= e($pageUrl($page + 1)) ?>">Suivant &raquo;</a><?php } ?>
    </nav>
<?php } ?>
