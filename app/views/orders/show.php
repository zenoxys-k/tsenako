<?php /** @var \app\model\Order $order */ /** @var \app\model\OrderLine[] $lines */ ?>
<h1>Commande #<?= e($order->id) ?></h1>
<p>Date : <?= e(date_fr($order->createdAt)) ?> · Statut : <?= e($order->statusLabel()) ?></p>
<?php if (isset($customerName)) { ?><p>Client : <?= e($customerName) ?> (<?= e($customerEmail) ?>)</p><?php } ?>
<?php if (!empty($statusError)) { ?><p role="alert"><?= e($statusError) ?></p><?php } ?>
<?php if ($isOwner && $order->status === 'draft') { ?>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="validated"><button type="submit">Valider la commande</button></form>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="cancelled"><button type="submit">Annuler la commande</button></form>
<?php } elseif ($isOwner && $order->status === 'validated') { ?>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="delivered"><button type="submit">Marquer comme livrée</button></form>
    <form method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="cancelled"><button type="submit">Annuler la commande</button></form>
<?php } ?>
<?php if ($isOwner && $order->status === 'draft' && !empty($products)) { ?>
    <h2>Ajouter une ligne</h2>
    <form method="post" action="/commandes/<?= e($order->id) ?>/lignes"><?= \app\utils\Csrf::field() ?>
        <label for="product_id">Produit</label>
        <select id="product_id" name="product_id" required>
            <?php foreach ($products as $product) { ?><option value="<?= e($product->id) ?>"<?= (string) ($old['product_id'] ?? '') === (string) $product->id ? ' selected' : '' ?>><?= e($product->name) ?> — <?= e(money($product->price)) ?> (stock <?= e($product->stock) ?>)</option><?php } ?>
        </select>
        <label for="quantity">Quantité</label><input id="quantity" name="quantity" type="number" min="1" max="1000000" value="<?= e($old['quantity'] ?? 1) ?>" required>
        <?php if (!empty($lineError)) { ?><strong role="alert"><?= e($lineError) ?></strong><?php } ?>
        <button type="submit">Ajouter la ligne</button>
    </form>
<?php } ?>
<table border="1" cellpadding="4">
    <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
    <tbody><?php foreach ($lines as $line) { ?>
        <tr><td><?= e($line->productName) ?></td><td><?= e(money($line->unitPrice)) ?></td><td><?= e($line->quantity) ?></td><td><?= e(money($line->subtotal)) ?></td></tr>
    <?php } ?></tbody>
</table>
<p><strong>Total : <?= e(money($order->total)) ?></strong></p>
<p><a href="/commandes">Retour à mes commandes</a></p>
