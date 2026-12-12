<h1><?= e(t('app.name')) ?></h1>
<p><?= e(t('home.lead')) ?></p>
<p>
    <a href="/produits"><?= e(t('home.see_products')) ?></a>
    <?php if (empty($currentUser)) { ?>
        · <a href="/register"><?= e(t('home.register')) ?></a>
        · <a href="/login"><?= e(t('home.login')) ?></a>
    <?php } ?>
</p>
