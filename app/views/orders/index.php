<?php /** @var \app\model\Order[] $orders */ ?>
<h1>Mes commandes</h1>
<p><a href="/commandes/nouvelle">Passer une commande</a></p>
<?php if (!$orders) { ?>
    <p>Vous n’avez pas encore de commande.</p>
<?php } else { ?>
    <table border="1" cellpadding="4">
        <thead><tr><th>Commande</th><th>Date</th><th>Statut</th><th>Total</th></tr></thead>
        <tbody><?php foreach ($orders as $order) { ?>
            <tr>
                <td><a href="/commandes/<?= e($order->id) ?>">#<?= e($order->id) ?></a></td>
                <td><?= e(date_fr($order->createdAt)) ?></td>
                <td><?= e($order->statusLabel()) ?></td>
                <td><?= e(money($order->total)) ?></td>
            </tr>
        <?php } ?></tbody>
    </table>
<?php } ?>
