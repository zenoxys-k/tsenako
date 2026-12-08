<?php /** Badge de stock : Rupture / Stock faible / Disponible. @var \app\model\Product $product */ ?>
<span class="badge badge-<?= e($product->stockStatus()) ?>"><?= e($product->stockLabel()) ?></span>
