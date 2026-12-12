<?php
/**
 * Liste des produits : recherche, filtres, tri sur toute la liste, pagination.
 * @var \app\model\Product[]      $items
 * @var \app\model\ProductFilter  $filter
 * @var array                     $categories
 * @var int $total @var int $page @var int $pages
 */
$labels = ['out' => t('Rupture', 'Out of stock'), 'low' => t('Stock faible', 'Low stock'), 'ok' => t('Disponible', 'Available'), 'alert' => t('En alerte (rupture ou faible)', 'Needs attention (out of stock or low)')];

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
        <h1><?= e(t('Produits', 'Products')) ?></h1>
        <p class="lede"><?= e($total) ?><?= e(t(' produit(s)', ' product(s)')) ?><?= e($filter->isFiltered() ? t(' correspondant à votre recherche', ' matching your search') : t(' dans le catalogue', ' in the catalog')) ?></p>
    </div>
    <p class="actions">
        <a class="btn" href="/produits/nouveau"><?= e(t('Nouveau produit', 'New product')) ?></a>
        <a class="btn btn-secondary" href="/corbeille"><?= e(t('Corbeille', 'Trash')) ?></a>
    </p>
</div>

<!-- Recherche et filtres : formulaire GET, donc l'adresse de la page contient la recherche (partageable, conservée au retour) -->
<form class="filters" method="get" action="/produits" role="search" aria-label="<?= e(t('Rechercher et filtrer les produits', 'Search and filter products')) ?>">
    <div class="field">
        <label for="q"><?= e(t('Rechercher', 'Search')) ?></label>
        <input id="q" name="q" type="search" value="<?= e($filter->search) ?>" maxlength="100" placeholder="<?= e(t('Nom, SKU ou catégorie', 'Name, SKU, or category')) ?>">
    </div>
    <div class="field">
        <label for="category"><?= e(t('Catégorie', 'Category')) ?></label>
        <select id="category" name="category">
            <option value=""><?= e(t('Toutes', 'All')) ?></option>
            <?php foreach ($categories as $category) { ?>
                <option value="<?= e($category['id']) ?>" <?= $filter->categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="field">
        <label for="stock"><?= e(t('Stock', 'Stock')) ?></label>
        <select id="stock" name="stock">
            <option value=""><?= e(t('Tous', 'All')) ?></option>
            <?php foreach ($labels as $value => $label) { ?>
                <option value="<?= e($value) ?>" <?= $filter->stockStatus === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="field">
        <label for="per_page"><?= e(t('Par page', 'Per page')) ?></label>
        <select id="per_page" name="per_page">
            <?php foreach (\app\model\ProductFilter::PER_PAGE_OPTIONS as $n) { ?>
                <option value="<?= e($n) ?>" <?= $filter->perPage === $n ? 'selected' : '' ?>><?= e($n) ?></option>
            <?php } ?>
        </select>
    </div>
    <label class="check"><input type="checkbox" name="mine" value="1" <?= $filter->mine ? 'checked' : '' ?>> <?= e(t('Mes produits', 'My products')) ?></label>
    <!-- Le tri en cours est conservé quand on relance la recherche -->
    <input type="hidden" name="sort" value="<?= e($filter->sort) ?>">
    <input type="hidden" name="dir" value="<?= e($filter->direction) ?>">
    <button type="submit" class="btn"><?= e(t('Appliquer', 'Apply')) ?></button>
    <?php if ($filter->isFiltered()) { ?><a class="btn btn-secondary" href="/produits"><?= e(t('Réinitialiser', 'Reset')) ?></a><?php } ?>
</form>

<?php if (!$items) { ?>
    <!-- État « liste vide » : le message dit pourquoi et ce qu'on peut faire -->
    <div class="empty">
        <?php if ($filter->isFiltered()) { ?>
            <p><?= e(t('Aucun produit ne correspond à votre recherche.', 'No products match your search.')) ?></p>
            <a class="btn" href="/produits"><?= e(t('Effacer les filtres', 'Clear filters')) ?></a>
        <?php } else { ?>
            <p><?= e(t('Aucun produit pour le moment.', 'There are no products yet.')) ?></p>
            <a class="btn" href="/produits/nouveau"><?= e(t('Ajouter le premier produit', 'Add the first product')) ?></a>
        <?php } ?>
    </div>
<?php } else { ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only"><?= e(t('Liste des produits', 'Product list')) ?> (<?= e($total) ?>), <?= e(t('page', 'page')) ?> <?= e($page) ?> <?= e(t('sur', 'of')) ?> <?= e($pages) ?></caption>
            <thead>
                <tr>
                    <?php $sortHeader('name', t('Nom', 'Name')); ?>
                    <?php $sortHeader('sku', 'SKU'); ?>
                    <?php $sortHeader('category', t('Catégorie', 'Category')); ?>
                    <?php $sortHeader('price', t('Prix', 'Price'), 'num'); ?>
                    <?php $sortHeader('stock', t('Stock', 'Stock'), 'num'); ?>
                    <th scope="col"><?= e(t('Statut', 'Status')) ?></th>
                    <th scope="col"><?= e(t('Propriétaire', 'Owner')) ?></th>
                    <th scope="col"><?= e(t('Actions', 'Actions')) ?></th>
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
                                <a href="/produits/<?= e($product->id) ?>/modifier"><?= e(t('Modifier', 'Edit')) ?></a>
                                <a href="/produits/<?= e($product->id) ?>/supprimer"><?= e(t('Supprimer', 'Delete')) ?></a>
                            <?php } else { ?>
                                <span aria-label="<?= e(t('Aucune action disponible', 'No action available')) ?>">—</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <nav class="pager" aria-label="<?= e(t('Pagination', 'Pagination')) ?>">
        <?php if ($page > 1) { ?><a href="<?= e($pageUrl($page - 1)) ?>">&laquo; <?= e(t('Précédent', 'Previous')) ?></a><?php } ?>
        <span><?= e(t('Page', 'Page')) ?> <?= e($page) ?> / <?= e($pages) ?> (<?= e($total) ?> <?= e(t('produits', 'products')) ?>)</span>
        <?php if ($page < $pages) { ?><a href="<?= e($pageUrl($page + 1)) ?>"><?= e(t('Suivant', 'Next')) ?> &raquo;</a><?php } ?>
    </nav>
<?php } ?>
