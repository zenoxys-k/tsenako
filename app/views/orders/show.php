<?php /** @var \app\model\Order $order */ /** @var \app\model\OrderLine[] $lines */ ?>
<h1>Commande #<?= e($order->id) ?></h1>
<p>Date : <?= e(date_fr($order->createdAt)) ?> · Statut : <?= e($order->statusLabel()) ?></p>
<?php if (!empty($statusError)) { ?><p role="alert"><?= e($statusError) ?></p><?php } ?>
<?php if ($order->status === 'draft') { ?>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="validated"><button type="submit">Valider la commande</button></form>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="cancelled"><button type="submit">Annuler la commande</button></form>
<?php } elseif ($order->status === 'validated') { ?>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="delivered"><button type="submit">Marquer comme livrée</button></form>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="cancelled"><button type="submit">Annuler la commande</button></form>
<?php } ?>
<table border="1" cellpadding="4">
    <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
    <tbody><?php foreach ($lines as $line) { ?>
        <tr><td><?= e($line->productName) ?></td><td><?= e(money($line->unitPrice)) ?></td><td><?= e($line->quantity) ?></td><td><?= e(money($line->subtotal)) ?></td></tr>
    <?php } ?></tbody>
</table>
<p><strong>Total : <?= e(money($order->total)) ?></strong></p>
<p><a href="/commandes">Retour à mes commandes</a></p>
