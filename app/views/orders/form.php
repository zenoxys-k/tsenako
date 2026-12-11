<?php
/**
 * @var \app\model\Customer[] $customers
 * @var array $errors
 * @var array $old
 */
?>
<h1>Nouvelle commande</h1>
<?php if (!$customers) { ?>
    <p class="empty">Aucun client pour le moment : une commande est toujours passée pour un client. <a href="/clients/nouveau">Créez d’abord un client</a>.</p>
<?php } else { ?>
<p>Choisissez le client. La commande commence en brouillon : vous ajoutez ensuite les produits un par un depuis son détail.</p>
<form class="form-panel" method="post" action="/commandes" novalidate>
    <?= \app\utils\Csrf::field() ?>
    <div class="field">
        <label for="customer_id">Client</label>
        <select id="customer_id" name="customer_id" required<?= isset($errors['customer_id']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">— Choisir un client —</option>
            <?php foreach ($customers as $c) { ?><option value="<?= e($c->id) ?>"<?= (string) ($old['customer_id'] ?? '') === (string) $c->id ? ' selected' : '' ?>><?= e($c->name) ?><?= $c->email ? ' (' . e($c->email) . ')' : '' ?></option><?php } ?>
        </select>
        <?php if (isset($errors['customer_id'])) { ?><p class="error" role="alert"><?= e($errors['customer_id']) ?></p><?php } ?>
        <small>Le client n’existe pas encore ? <a href="/clients/nouveau">Créer un client</a>.</small>
    </div>
    <button type="submit" class="btn">Créer le brouillon</button>
</form>
<?php } ?>
<p><a href="<?= e($listUrl) ?>">Retour aux commandes</a></p>
