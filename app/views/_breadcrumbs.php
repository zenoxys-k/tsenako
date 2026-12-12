<?php
/**
 * Fil d'Ariane. $breadcrumbs = [['Libellé', '/adresse'], ['Page courante', null]].
 * Le dernier élément (sans adresse) est la page en cours.
 * @var array $breadcrumbs
 */
if (!empty($breadcrumbs)) { ?>
<nav class="breadcrumb" aria-label="<?= e(t('Fil d’Ariane', 'Breadcrumb')) ?>">
    <ol>
        <?php foreach ($breadcrumbs as [$label, $url]) { ?>
            <li<?= $url === null ? ' aria-current="page"' : '' ?>><?php if ($url !== null) { ?><a href="<?= e($url) ?>"><?= e($label) ?></a><?php } else { ?><?= e($label) ?><?php } ?></li>
        <?php } ?>
    </ol>
</nav>
<?php } ?>
