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
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Tsenako</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <?php include __DIR__ . '/_assets.php'; ?>
</head>
<body class="<?= $currentUser ? 'app' : 'guest' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<?php if ($currentUser) { ?>
<div class="shell">
<header class="sidebar">
    <a class="brand" href="/">Tsenako</a>
    <nav class="menu" aria-label="Menu principal">
        <?php
        $link('/tableau-de-bord', 'Tableau de bord');
        $link('/commandes', 'Commandes');
        $link('/produits', 'Produits');
        if ($currentUser->isAdmin()) { $link('/categories', 'Catégories'); $link('/admin/journal', 'Journal'); }
        ?>
    </nav>
    <div class="sidebar-foot">
        <?php $link('/profil', 'Mon profil', 'account'); ?>
        <form method="post" action="/logout" class="inline"><?= \app\utils\Csrf::field() ?><button type="submit" class="link">Déconnexion</button></form>
    </div>
</header>
<div class="main-col">
<?php } else { ?>
<header class="guest-bar">
    <a class="brand" href="/">Tsenako</a>
    <nav aria-label="Menu principal"><?php $link('/produits', 'Produits'); $link('/login', 'Connexion'); $link('/register', 'Inscription', 'btn'); ?></nav>
</header>
<?php } ?>
<main id="contenu">
    <?php include __DIR__ . '/_breadcrumbs.php'; ?>
    <?php foreach ($flashes as $flash) { ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p><?php } ?>
    <?php if ($currentUser && !$currentUser->isEmailVerified()) { ?>
        <form class="notice" method="post" action="/verification/renvoyer">
            <?= \app\utils\Csrf::field() ?>Adresse e-mail non confirmée : consultation seule. <button type="submit" class="btn btn-secondary">Renvoyer le lien</button>
        </form>
    <?php } ?>
    <?= $content ?>
</main>
<footer>Tsenako · Gestion du magasin</footer>
<?php if ($currentUser) { ?></div></div><?php } ?>
</body>
</html>
