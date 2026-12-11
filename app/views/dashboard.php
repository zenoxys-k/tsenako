<h1>Tableau de bord</h1>
<nav class="period" aria-label="Période">
    <?php foreach ($periods as $p) { ?>
        <a href="/tableau-de-bord?periode=<?= $p ?>"<?= $p === $days ? ' aria-current="true"' : '' ?>><?= $p ?> jours</a>
    <?php } ?>
</nav>
<ul class="panel">
    <li>Commandes du jour (<?= e(date('d/m/Y', strtotime($today))) ?>) : <a href="<?= e($todayUrl) ?>"><strong><?= $todayCount ?></strong></a></li>
    <li>Chiffre d’affaires sur <?= $days ?> jours : <a href="<?= e($salesUrl) ?>"><strong><?= e(money($revenue)) ?></strong></a></li>
    <li>Commandes en attente de livraison (toutes dates) : <a href="<?= e($pendingUrl) ?>"><strong><?= $pendingCount ?></strong></a></li>
</ul>

<h2>Alertes</h2>
<ul class="alerts">
    <?php if ($lowStockCount > 0) { ?>
        <li class="alert alert-warn"><span aria-hidden="true">⚠</span> <strong>Stock bas :</strong> <a href="<?= e($lowStockUrl) ?>"><?= $lowStockCount ?> produit(s)</a> à ou sous leur seuil d’alerte (rupture comprise).</li>
    <?php } else { ?>
        <li class="alert alert-ok"><span aria-hidden="true">✔</span> <strong>Stock bas :</strong> aucun produit à ou sous son seuil d’alerte.</li>
    <?php } ?>
    <?php if ($lateCount > 0) { ?>
        <li class="alert alert-warn"><span aria-hidden="true">⚠</span> <strong>Commandes en retard :</strong> <a href="<?= e($lateUrl) ?>"><?= $lateCount ?> commande(s)</a> validée(s) et non livrée(s) depuis plus de <?= $lateDays ?> jours.</li>
    <?php } else { ?>
        <li class="alert alert-ok"><span aria-hidden="true">✔</span> <strong>Commandes en retard :</strong> aucune commande validée en attente depuis plus de <?= $lateDays ?> jours.</li>
    <?php } ?>
</ul>

<h2>Chiffre d’affaires par jour</h2>
<?php $max = max($series); if ($max === 0) { ?>
    <p class="empty">Aucune vente sur cette période. Choisissez une période plus longue ou <a href="/commandes/nouvelle">passez une commande</a>.</p>
<?php } else { $step = 600 / count($series); $i = 0; ?>
    <svg class="chart" viewBox="0 0 600 200" role="img" aria-label="Chiffre d’affaires par jour, détail dans le tableau ci-dessous">
        <text x="0" y="14">Maximum : <?= e(money($max)) ?></text>
        <?php foreach ($series as $day => $total) { $h = round($total / $max * 150, 1); ?>
            <rect class="bar-ok" x="<?= round($i++ * $step, 1) ?>" y="<?= 175 - $h ?>" width="<?= round($step * .8, 1) ?>" height="<?= $h ?>"><title><?= e(date('d/m', strtotime($day)) . ' : ' . money($total)) ?></title></rect>
        <?php } ?>
        <text x="0" y="195"><?= e(date('d/m', strtotime($from))) ?></text>
        <text x="600" y="195" text-anchor="end"><?= e(date('d/m', strtotime($today))) ?></text>
    </svg>
    <details><summary>Voir les valeurs</summary>
        <table><thead><tr><th>Jour</th><th>Montant</th></tr></thead><tbody>
            <?php foreach ($series as $day => $total) { ?><tr><td><?= e(date('d/m/Y', strtotime($day))) ?></td><td><?= e(money($total)) ?></td></tr><?php } ?>
        </tbody></table>
    </details>
<?php } ?>
<p class="source">Source : table des commandes, à la date de création (UTC). Chiffre d’affaires = commandes validées et livrées. Alertes : stock bas = stock ≤ seuil de chaque produit ; en retard = validée depuis plus de <?= $lateDays ?> jours, non livrée. Calculé le <?= e(date('d/m/Y H:i')) ?> UTC.</p>
