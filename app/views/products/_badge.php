<?php /** Badge de stock : Rupture / Stock faible / Disponible. @var \app\model\Product $product */ ?>
<?php $statusLabel = ['out' => t('Rupture', 'Out of stock'), 'low' => t('Stock faible', 'Low stock'), 'ok' => t('Disponible', 'Available')][$product->stockStatus()]; ?>
<span class="badge badge-<?= e($product->stockStatus()) ?>"><?= e($statusLabel) ?></span>
