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
<html lang="<?= e(\app\utils\I18n::locale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(t('app.name')) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <?php include __DIR__ . '/_assets.php'; ?>
</head>
<body class="<?= $currentUser ? 'app' : 'guest' ?>">
<a class="skip" href="#contenu"><?= e(t('a11y.skip')) ?></a>
<div id="net-status" class="net-status" role="status" aria-live="polite" hidden></div>
<?php if ($currentUser) { ?>
<div class="shell">
<header class="sidebar">
    <a class="brand" href="/"><?= e(t('app.name')) ?></a>
    <nav class="menu" aria-label="<?= e(t('a11y.main_menu')) ?>">
        <?php
        $link('/tableau-de-bord', t('nav.dashboard'));
        $link('/commandes', t('nav.orders'));
        $link('/produits', t('nav.products'));
        if ($currentUser->isAdmin()) { $link('/categories', t('nav.categories')); $link('/admin/journal', t('nav.journal')); }
        ?>
    </nav>
    <?php if (!empty($alertCount)) { ?>
        <?php /* Notification de stock : seulement si l'utilisateur l'a activée dans ses préférences (0 sinon, voir BaseController). */ ?>
        <p class="stock-alert" role="status"><a href="/tableau-de-bord">⚠ <?= e(t('alerts.badge', ['count' => (int) $alertCount])) ?></a></p>
    <?php } ?>
    <div class="sidebar-foot">
        <?php $link('/profil', t('nav.profile'), 'account'); ?>
        <form method="post" action="/logout" class="inline"><?= \app\utils\Csrf::field() ?><button type="submit" class="link"><?= e(t('nav.logout')) ?></button></form>
    </div>
</header>
<div class="main-col">
<?php } else { ?>
<header class="guest-bar">
    <a class="brand" href="/"><?= e(t('app.name')) ?></a>
    <nav aria-label="<?= e(t('a11y.main_menu')) ?>"><?php $link('/produits', t('nav.products')); $link('/login', t('nav.login')); $link('/register', t('nav.register'), 'btn'); ?></nav>
</header>
<?php } ?>
<main id="contenu">
    <?php include __DIR__ . '/_breadcrumbs.php'; ?>
    <?php foreach ($flashes as $flash) { ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p><?php } ?>
    <?php if ($currentUser && !$currentUser->isEmailVerified()) { ?>
        <form class="notice" method="post" action="/verification/renvoyer">
            <?= \app\utils\Csrf::field() ?><?= e(t('notice.unverified')) ?> <button type="submit" class="btn btn-secondary"><?= e(t('notice.resend')) ?></button>
        </form>
    <?php } ?>
    <?= $content ?>
</main>
<footer><?= e(t('app.footer')) ?></footer>
<?php if ($currentUser) { ?></div></div><?php } ?>
</body>
</html>
