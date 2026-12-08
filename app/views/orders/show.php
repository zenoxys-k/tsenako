<?php /** @var \app\model\Order $order */ /** @var \app\model\OrderLine[] $lines */ ?>
<h1>Commande #<?= e($order->id) ?></h1>
<p>Date : <?= e($order->createdAt) ?> · Statut : <?= e($order->status) ?></p>
<table border="1" cellpadding="4">
    <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
    <tbody><?php foreach ($lines as $line) { ?>
        <tr><td><?= e($line->productName) ?></td><td><?= e(money($line->unitPrice)) ?></td><td><?= e($line->quantity) ?></td><td><?= e(money($line->subtotal)) ?></td></tr>
    <?php } ?></tbody>
</table>
<p><strong>Total : <?= e(money($order->total)) ?></strong></p>
<p><a href="/commandes">Retour à mes commandes</a></p>
