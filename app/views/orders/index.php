<?php /** @var \app\model\Order[] $orders */ ?>
<h1><?= e($title) ?></h1>
<p class="actions"><a class="btn" href="/commandes/nouvelle">Passer une commande</a></p>
<?php if (!empty($filters)) { ?>
    <p>Liste filtrée : <strong><?= count($orders) ?></strong> commande(s), total <strong><?= e(money(array_sum(array_column($orders, 'total')))) ?></strong>. <a href="/commandes">Retirer le filtre</a></p>
<?php } ?>
<?php if (!$orders) { ?>
    <p class="empty"><?= empty($filters) ? 'Aucune commande pour le moment. Cliquez sur « Passer une commande » pour créer la première.' : 'Aucune commande pour ce filtre. Retirez le filtre pour tout afficher.' ?></p>
<?php } else { ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Commande</th><?php if (!empty($isAdmin)) { ?><th>Client</th><?php } ?><th>Date</th><th>Statut</th><th class="num">Total</th><?php if (!empty($isAdmin)) { ?><th>Gestion</th><?php } ?></tr></thead>
        <tbody><?php foreach ($orders as $order) { ?>
            <tr>
                <td><a href="/commandes/<?= e($order->id) ?>">#<?= e($order->id) ?></a></td>
                <?php if (!empty($isAdmin)) { ?><td><?= e($order->customerName ?? '') ?></td><?php } ?>
                <td><?= e(date_fr($order->createdAt)) ?></td>
                <td><?= e($order->statusLabel()) ?></td>
                <td class="num"><?= e(money($order->total)) ?></td>
                <?php if (!empty($isAdmin) && in_array($order->status, ['draft', 'validated'], true)) { ?><td><form method="post" action="/commandes/<?= e($order->id) ?>/annuler"><?= \app\utils\Csrf::field() ?><button type="submit" class="btn btn-danger">Annuler (gestionnaire)</button></form></td><?php } ?>
            </tr>
        <?php } ?></tbody>
    </table></div>
<?php } ?>
