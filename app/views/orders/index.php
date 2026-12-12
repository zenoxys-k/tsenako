<?php
/**
 * @var \app\model\Order[] $orders
 * @var array $filters
 * @var array $sort
 */
/** En-tête de colonne triable : un clic trie TOUTE la liste et garde les filtres. */
$sortHeader = static function (string $key, string $label, string $class = '') use ($filters, $sort): void {
    $active = $sort['tri'] === $key;
    $next = $active && $sort['sens'] === 'asc' ? 'desc' : 'asc';
    $aria = $active ? ($sort['sens'] === 'asc' ? 'ascending' : 'descending') : 'none';
    $url = query_url('/commandes', $filters + ['tri' => $key, 'sens' => $next]);
    echo '<th scope="col"' . ($class ? ' class="' . $class . '"' : '') . ' aria-sort="' . $aria . '"><a class="th-sort" href="' . e($url) . '">' . e($label)
        . '<span class="sort-mark" aria-hidden="true">' . ($active ? ($sort['sens'] === 'asc' ? '▲' : '▼') : '') . '</span></a></th>';
};
$statusOptions = ['' => t('Tous les statuts', 'All statuses'), 'draft' => t('Brouillon', 'Draft'), 'validated' => t('Validée', 'Validated'), 'delivered' => t('Livrée', 'Delivered'), 'cancelled' => t('Annulée', 'Cancelled'), 'ca' => t('Comptées dans le chiffre d’affaires (validées + livrées)', 'Counted in revenue (validated + delivered)')];
?>
<h1><?= e($title) ?></h1>
<p class="actions"><a class="btn" href="/commandes/nouvelle"><?= e(t('Passer une commande', 'Place an order')) ?></a></p>

<form method="get" action="/commandes" class="form-panel" aria-label="<?= e(t('Filtrer les commandes', 'Filter orders')) ?>">
    <div class="field"><label for="statut"><?= e(t('Statut', 'Status')) ?></label>
        <select id="statut" name="statut">
            <?php foreach ($statusOptions as $value => $label) { ?><option value="<?= e($value) ?>"<?= ($filters['statut'] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php } ?>
        </select></div>
    <div class="field"><label for="du"><?= e(t('Du', 'From')) ?></label><input id="du" name="du" type="date" value="<?= e($filters['du'] ?? '') ?>"></div>
    <div class="field"><label for="au"><?= e(t('Au', 'To')) ?></label><input id="au" name="au" type="date" value="<?= e($filters['au'] ?? '') ?>"></div>
    <?php if ($sort['tri'] !== 'id' || $sort['sens'] !== 'desc') { ?>
        <input type="hidden" name="tri" value="<?= e($sort['tri']) ?>"><input type="hidden" name="sens" value="<?= e($sort['sens']) ?>">
    <?php } ?>
    <button type="submit" class="btn"><?= e(t('Filtrer', 'Filter')) ?></button>
    <?php if (!empty($filters)) { ?><a class="btn btn-secondary" href="/commandes"><?= e(t('Retirer le filtre', 'Clear filter')) ?></a><?php } ?>
</form>

<?php if (!empty($filters)) { ?>
    <p><?= e(t('Liste filtrée :', 'Filtered list:')) ?> <strong><?= count($orders) ?></strong> <?= e(t('commande(s), total', 'order(s), total')) ?> <strong><?= e(money(array_sum(array_column($orders, 'total')))) ?></strong>.</p>
<?php } ?>
<?php if (!$orders) { ?>
    <p class="empty"><?= e(empty($filters) ? t('Aucune commande pour le moment. Cliquez sur « Passer une commande » pour créer la première.', 'There are no orders yet. Click “Place an order” to create the first one.') : t('Aucune commande pour ce filtre. Retirez le filtre pour tout afficher.', 'No orders match this filter. Clear the filter to see all orders.')) ?></p>
<?php } else { ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <?php $sortHeader('id', t('Commande', 'Order')); ?>
            <?php if (!empty($isAdmin)) { $sortHeader('client', t('Client', 'Customer')); } ?>
            <?php $sortHeader('date', t('Date', 'Date')); $sortHeader('statut', t('Statut', 'Status')); $sortHeader('total', t('Total', 'Total'), 'num'); ?>
            <?php if (!empty($isAdmin)) { ?><th scope="col"><?= e(t('Gestion', 'Management')) ?></th><?php } ?>
        </tr></thead>
        <tbody><?php foreach ($orders as $order) { ?>
            <tr>
                <td><a href="/commandes/<?= e($order->id) ?>">#<?= e($order->id) ?></a></td>
                <?php if (!empty($isAdmin)) { ?><td><?= e($order->customerName ?? '') ?></td><?php } ?>
                <td><?= e(date_fr($order->createdAt)) ?></td>
                <td><?= e(['draft' => t('Brouillon', 'Draft'), 'validated' => t('Validée', 'Validated'), 'delivered' => t('Livrée', 'Delivered'), 'cancelled' => t('Annulée', 'Cancelled')][$order->status] ?? $order->statusLabel()) ?></td>
                <td class="num"><?= e(money($order->total)) ?></td>
                <?php if (!empty($isAdmin)) { ?><td><?php if (in_array($order->status, ['draft', 'validated'], true)) { ?><form method="post" action="/commandes/<?= e($order->id) ?>/annuler"><?= \app\utils\Csrf::field() ?><button type="submit" class="btn btn-danger"><?= e(t('Annuler (gestionnaire)', 'Cancel (manager)')) ?></button></form><?php } ?></td><?php } ?>
            </tr>
        <?php } ?></tbody>
    </table></div>
<?php } ?>
