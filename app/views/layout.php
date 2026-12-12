<?php
/**
 * Gabarit commun : menu latéral (connecté) ou barre du haut (visiteur).
 * @var string $title
 * @var \app\model\User|null $currentUser
 * @var string $content
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$link = static function (string $url, string $label, string $class = '') use ($path): void {
    $active = $url === '/' ? $path === '/' : str_starts_with($path, $url);
    echo '<a href="' . e($url) . '"' . ($class ? ' class="' . $class . '"' : '') . ($active ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="<?= e($currentUser?->language ?? 'fr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Tsenako</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <?php include __DIR__ . '/_assets.php'; ?>
</head>
<body class="<?= $currentUser ? 'app' : 'guest' ?>">
<a class="skip" href="#contenu"><?= e(t('Aller au contenu', 'Skip to content')) ?></a>
<?php if ($currentUser) { ?>
<div class="shell">
<header class="sidebar">
    <a class="brand" href="/">Tsenako</a>
    <nav class="menu" aria-label="<?= e(t('Menu principal', 'Main menu')) ?>">
        <?php
        $link('/tableau-de-bord', t('Tableau de bord', 'Dashboard'));
        $link('/commandes', t('Commandes', 'Orders'));
        $link('/produits', t('Produits', 'Products'));
        if ($currentUser->isAdmin()) { $link('/categories', t('Catégories', 'Categories')); $link('/admin/journal', t('Journal', 'Audit log')); }
        ?>
    </nav>
    <div class="sidebar-foot">
        <?php $link('/profil', t('Mon profil', 'My profile'), 'account'); ?>
        <form method="post" action="/logout" class="inline"><?= \app\utils\Csrf::field() ?><button type="submit" class="link"><?= e(t('Déconnexion', 'Log out')) ?></button></form>
    </div>
</header>
<div class="main-col">
<?php } else { ?>
<header class="guest-bar">
    <a class="brand" href="/">Tsenako</a>
    <nav aria-label="<?= e(t('Menu principal', 'Main menu')) ?>"><?php $link('/produits', t('Produits', 'Products')); $link('/login', t('Connexion', 'Log in')); $link('/register', t('Inscription', 'Sign up'), 'btn'); ?></nav>
</header>
<?php } ?>
<main id="contenu">
    <?php include __DIR__ . '/_breadcrumbs.php'; ?>
    <?php foreach ($flashes as $flash) { ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p><?php } ?>
    <?php if ($currentUser && $alertCount > 0) { ?>
        <p class="notice" role="status"><?= e(t('Notification de stock :', 'Stock alert:')) ?> <?= e($alertCount) ?> <?= e(t('produit(s) en rupture ou sous le seuil minimal.', 'product(s) are out of stock or below the minimum.')) ?> <a href="/produits"><?= e(t('Voir les produits', 'View products')) ?></a></p>
    <?php } ?>
    <?php if ($currentUser && !$currentUser->isEmailVerified()) { ?>
        <form class="notice" method="post" action="/verification/renvoyer">
            <?= \app\utils\Csrf::field() ?><?= e(t('Adresse e-mail non confirmée : consultation seule.', 'Email not verified: read only access.')) ?> <button type="submit" class="btn btn-secondary"><?= e(t('Renvoyer le lien', 'Resend the link')) ?></button>
        </form>
    <?php } ?>
    <?= $content ?>
</main>
<footer>Tsenako · <?= e(t('Gestion du magasin', 'Store management')) ?></footer>
<?php if ($currentUser) { ?></div></div><?php } ?>
</body>
</html>
