<?php /** @var \app\model\Order $order */ /** @var \app\model\OrderLine[] $lines */ ?>
<h1>Commande #<?= e($order->id) ?></h1>
<p>Date : <?= e(date_fr($order->createdAt)) ?> · Statut : <?= e($order->statusLabel()) ?></p>
<?php if (isset($customerName)) { ?><p>Client : <?= e($customerName) ?> (<?= e($customerEmail) ?>)</p><?php } ?>
<?php if ($isOwner && $order->status === 'draft') { ?>
    <form class="inline" method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="validated"><button type="submit" class="btn">Valider la commande</button></form>
    <form class="inline" method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="cancelled"><button type="submit" class="btn btn-danger">Annuler la commande</button></form>
<?php } elseif ($isOwner && $order->status === 'validated') { ?>
    <form class="inline" method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="delivered"><button type="submit" class="btn">Marquer comme livrée</button></form>
    <form class="inline" method="post" action="/commandes/<?= e($order->id) ?>/statut"><?= \app\utils\Csrf::field() ?><input type="hidden" name="status" value="cancelled"><button type="submit" class="btn btn-danger">Annuler la commande</button></form>
<?php } ?>
<?php if ($isOwner && $order->status === 'draft' && !empty($products)) { ?>
    <h2>Ajouter une ligne</h2>
    <form method="post" action="/commandes/<?= e($order->id) ?>/lignes" class="form-panel"><?= \app\utils\Csrf::field() ?>
        <div class="field"><label for="product_id">Produit</label>
        <select id="product_id" name="product_id" required>
            <?php foreach ($products as $product) { ?><option value="<?= e($product->id) ?>"<?= (string) ($old['product_id'] ?? '') === (string) $product->id ? ' selected' : '' ?>><?= e($product->name) ?> — <?= e(money($product->price)) ?> (stock <?= e($product->stock) ?>)</option><?php } ?>
        </select>
        </div><div class="field"><label for="quantity">Quantité</label><input id="quantity" name="quantity" type="number" min="1" max="1000000" value="<?= e($old['quantity'] ?? 1) ?>" required>
        </div><button type="submit" class="btn">Ajouter la ligne</button>
    </form>
<?php } ?>
<?php if ($isOwner && $order->status === 'draft' && empty($products)) { ?>
    <p class="empty">Aucun produit en stock pour le moment. Revenez après un réapprovisionnement, ou <a href="/produits">consultez le catalogue</a>.</p>
<?php } ?>
<?php if (!$lines) { ?>
    <p class="empty">Cette commande ne contient aucune ligne.<?php if ($isOwner && $order->status === 'draft' && !empty($products)) { ?> Choisissez un produit et une quantité ci-dessus, puis « Ajouter la ligne ».<?php } ?></p>
<?php } else { ?>
<div class="table-wrap"><table>
    <thead><tr><th>Produit</th><th class="num">Prix unitaire</th><th class="num">Quantité</th><th class="num">Sous-total</th></tr></thead>
    <tbody><?php foreach ($lines as $line) { ?>
        <tr><td><?= e($line->productName) ?></td><td class="num"><?= e(money($line->unitPrice)) ?></td><td class="num"><?= e($line->quantity) ?></td><td class="num"><?= e(money($line->subtotal)) ?></td></tr>
    <?php } ?></tbody>
</table></div>
<?php } ?>
<p><strong>Total : <?= e(money($order->total)) ?></strong></p>
<h2>Historique des statuts</h2>
<?php if (!$history) { ?>
    <p class="empty">Aucun changement enregistré pour cette commande.</p>
<?php } else { ?>
<div class="table-wrap"><table>
    <thead><tr><th>Date (UTC)</th><th>Ancien statut</th><th>Nouveau statut</th><th>Utilisateur</th></tr></thead>
    <tbody><?php foreach ($history as $change) { ?>
        <tr><td><?= e(date_fr($change['changed_at'])) ?></td><td><?= e($change['old_status'] === null ? '—' : \app\model\Order::label($change['old_status'])) ?></td><td><?= e(\app\model\Order::label($change['new_status'])) ?></td><td><?= e($change['user_name'] ?? '—') ?></td></tr>
    <?php } ?></tbody>
</table></div>
<?php } ?>
<p><a href="<?= e($listUrl) ?>">Retour aux commandes</a></p>
