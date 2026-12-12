<h1><?= e(t('Tableau de bord', 'Dashboard')) ?></h1>
<nav class="period" aria-label="<?= e(t('Période', 'Period')) ?>">
    <?php foreach ($periods as $p) { ?>
        <a href="/tableau-de-bord?periode=<?= $p ?>"<?= $p === $days ? ' aria-current="true"' : '' ?>><?= $p . e(t(' jours', ' days')) ?></a>
    <?php } ?>
</nav>
<ul class="panel">
    <li><?= e(t('Commandes du jour', 'Orders today')) ?> (<?= e(date('d/m/Y', strtotime($today))) ?>) : <a href="<?= e($todayUrl) ?>"><strong><?= $todayCount ?></strong></a></li>
    <li><?= e(t('Chiffre d’affaires sur', 'Revenue over')) ?> <?= $days . e(t(' jours', ' days')) ?> : <a href="<?= e($salesUrl) ?>"><strong><?= e(money($revenue)) ?></strong></a></li>
    <li><?= e(t('Commandes en attente de livraison (toutes dates)', 'Orders awaiting delivery (all dates)')) ?> : <a href="<?= e($pendingUrl) ?>"><strong><?= $pendingCount ?></strong></a></li>
</ul>

<h2><?= e(t('Chiffre d’affaires par jour', 'Daily revenue')) ?></h2>
<?php $max = max($series); if ($max === 0) { ?>
    <p class="empty"><?= e(t('Aucune vente sur cette période. Choisissez une période plus longue ou', 'No sales in this period. Choose a longer period or')) ?> <a href="/commandes/nouvelle"><?= e(t('passez une commande', 'place an order')) ?></a>.</p>
<?php } else { $step = 600 / count($series); $i = 0; ?>
    <svg class="chart" viewBox="0 0 600 200" role="img" aria-label="<?= e(t('Chiffre d’affaires par jour, détail dans le tableau ci-dessous', 'Daily revenue, details in the table below')) ?>">
        <text x="0" y="14"><?= e(t('Maximum', 'Maximum')) ?> : <?= e(money($max)) ?></text>
        <?php foreach ($series as $day => $total) { $h = round($total / $max * 150, 1); ?>
            <rect class="bar-ok" x="<?= round($i++ * $step, 1) ?>" y="<?= 175 - $h ?>" width="<?= round($step * .8, 1) ?>" height="<?= $h ?>"><title><?= e(date('d/m', strtotime($day)) . ' : ' . money($total)) ?></title></rect>
        <?php } ?>
        <text x="0" y="195"><?= e(date('d/m', strtotime($from))) ?></text>
        <text x="600" y="195" text-anchor="end"><?= e(date('d/m', strtotime($today))) ?></text>
    </svg>
    <details><summary><?= e(t('Voir les valeurs', 'View values')) ?></summary>
        <table><thead><tr><th><?= e(t('Jour', 'Day')) ?></th><th><?= e(t('Montant', 'Amount')) ?></th></tr></thead><tbody>
            <?php foreach ($series as $day => $total) { ?><tr><td><?= e(date('d/m/Y', strtotime($day))) ?></td><td><?= e(money($total)) ?></td></tr><?php } ?>
        </tbody></table>
    </details>
<?php } ?>
<p class="source"><?= e(t('Source : table des commandes, à la date de création (UTC). Chiffre d’affaires = commandes validées et livrées. Calculé le', 'Source: orders table, by creation date (UTC). Revenue includes validated and delivered orders. Calculated at')) ?> <?= e(date('d/m/Y H:i')) ?> UTC.</p>
