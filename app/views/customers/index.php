<?php /** @var \app\model\Customer[] $customers */ ?>
<h1>Clients</h1>
<p class="actions"><a class="btn" href="/clients/nouveau">Nouveau client</a></p>
<form method="get" action="/clients" class="form-panel" role="search">
    <div class="field"><label for="q">Rechercher (nom, e-mail, téléphone)</label>
    <input id="q" name="q" type="search" maxlength="100" value="<?= e($q) ?>"></div>
    <button type="submit" class="btn">Rechercher</button>
    <?php if ($q !== '') { ?><a class="btn btn-secondary" href="/clients">Effacer</a><?php } ?>
</form>
<?php if (!$customers) { ?>
    <p class="empty"><?= $q === '' ? 'Aucun client pour le moment. Cliquez sur « Nouveau client » : il en faut un pour passer une commande.' : 'Aucun client ne correspond à cette recherche.' ?></p>
<?php } else { ?>
<div class="table-wrap"><table>
    <thead><tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Téléphone</th><?php if (!empty($isAdmin)) { ?><th scope="col">Créé par</th><?php } ?><th scope="col" class="num">Commandes</th><th scope="col">Actions</th></tr></thead>
    <tbody><?php foreach ($customers as $c) { ?>
        <tr>
            <th scope="row"><?= e($c->name) ?></th>
            <td><?= e($c->email ?? '—') ?></td>
            <td><?= e($c->phone ?? '—') ?></td>
            <?php if (!empty($isAdmin)) { ?><td><?= e($c->ownerName) ?></td><?php } ?>
            <td class="num"><?= e($c->orderCount) ?></td>
            <td><a href="/clients/<?= e($c->id) ?>/modifier">Modifier</a> <a href="/clients/<?= e($c->id) ?>/supprimer">Supprimer</a></td>
        </tr>
    <?php } ?></tbody>
</table></div>
<?php } ?>
