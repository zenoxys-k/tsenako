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
$statusOptions = ['' => 'Tous les statuts', 'draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée', 'ca' => 'Comptées dans le chiffre d’affaires (validées + livrées)'];
?>
<h1><?= e($title) ?></h1>
<p class="actions"><a class="btn" href="/commandes/nouvelle">Passer une commande</a></p>

<?php if (!empty($filters['retard'])) { ?>
    <p class="flash flash-info">Filtre actif : commandes validées et non livrées depuis plus de <?= \app\model\Order::LATE_AFTER_DAYS ?> jours (commandes en retard).</p>
<?php } ?>
<form method="get" action="/commandes" class="form-panel" aria-label="Filtrer les commandes">
    <div class="field"><label for="statut">Statut</label>
        <select id="statut" name="statut">
            <?php foreach ($statusOptions as $value => $label) { ?><option value="<?= e($value) ?>"<?= ($filters['statut'] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php } ?>
        </select></div>
    <div class="field"><label for="du">Du</label><input id="du" name="du" type="date" value="<?= e($filters['du'] ?? '') ?>"></div>
    <div class="field"><label for="au">Au</label><input id="au" name="au" type="date" value="<?= e($filters['au'] ?? '') ?>"></div>
    <?php if ($sort['tri'] !== 'id' || $sort['sens'] !== 'desc') { ?>
        <input type="hidden" name="tri" value="<?= e($sort['tri']) ?>"><input type="hidden" name="sens" value="<?= e($sort['sens']) ?>">
    <?php } ?>
    <button type="submit" class="btn">Filtrer</button>
    <?php if (!empty($filters)) { ?><a class="btn btn-secondary" href="/commandes">Retirer le filtre</a><?php } ?>
</form>

<?php if (!empty($filters)) { ?>
    <p>Liste filtrée : <strong><?= count($orders) ?></strong> commande(s), total <strong><?= e(money(array_sum(array_column($orders, 'total')))) ?></strong>.</p>
<?php } ?>
<?php if (!$orders) { ?>
    <p class="empty"><?= empty($filters) ? 'Aucune commande pour le moment. Cliquez sur « Passer une commande » pour créer la première.' : 'Aucune commande pour ce filtre. Retirez le filtre pour tout afficher.' ?></p>
<?php } else { ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <?php $sortHeader('id', 'Commande'); ?>
            <?php if (!empty($isAdmin)) { $sortHeader('client', 'Client'); } ?>
            <?php $sortHeader('date', 'Date'); $sortHeader('statut', 'Statut'); $sortHeader('total', 'Total', 'num'); ?>
            <?php if (!empty($isAdmin)) { ?><th scope="col">Gestion</th><?php } ?>
        </tr></thead>
        <tbody><?php foreach ($orders as $order) { ?>
            <tr>
                <td><a href="/commandes/<?= e($order->id) ?>">#<?= e($order->id) ?></a></td>
                <?php if (!empty($isAdmin)) { ?><td><?= e($order->customerName ?? '') ?></td><?php } ?>
                <td><?= e(date_fr($order->createdAt)) ?></td>
                <td><?= e($order->statusLabel()) ?></td>
                <td class="num"><?= e(money($order->total)) ?></td>
                <?php if (!empty($isAdmin)) { ?><td><?php if (in_array($order->status, ['draft', 'validated'], true)) { ?><form method="post" action="/commandes/<?= e($order->id) ?>/annuler"><?= \app\utils\Csrf::field() ?><button type="submit" class="btn btn-danger">Annuler (gestionnaire)</button></form><?php } ?></td><?php } ?>
            </tr>
        <?php } ?></tbody>
    </table></div>
<?php } ?>
