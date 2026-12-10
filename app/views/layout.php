<?php
/**
 * Gabarit commun.
 * @var string $title
 * @var \app\model\User|null $currentUser
 * @var string $content  contenu de la vue
 */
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
<body>
<header>
    <strong>Tsenako</strong>
    <nav>
        <a href="/">Accueil</a>
        <a href="/produits">Produits</a>
        <?php if ($currentUser && $currentUser->isAdmin()) { ?><a href="/categories">Catégories</a><?php } ?>
        <?php if ($currentUser) { ?>
            <span>Connecté : <?= e($currentUser->name) ?></span>
            <a href="/tableau-de-bord">Tableau de bord</a>
            <a href="/commandes">Mes commandes</a>
            <a href="/profil">Mon profil</a>
            <!-- Déconnexion en POST -->
            <form method="post" action="/logout" style="display:inline">
    <?= \app\utils\Csrf::field() ?>
                <button type="submit">Déconnexion</button>
            </form>
        <?php } else { ?>
            <a href="/login">Connexion</a>
            <a href="/register">Inscription</a>
        <?php } ?>
    </nav>
    <hr>
</header>

<main>
    <?php include __DIR__ . '/_breadcrumbs.php'; ?>
    <?php foreach ($flashes as $flash) { ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p><?php } ?>
    <?php if ($currentUser && !$currentUser->isEmailVerified()) { ?>
        <form class="notice" method="post" action="/verification/renvoyer">
            <?= \app\utils\Csrf::field() ?>Adresse e-mail non confirmée. <button type="submit">Renvoyer le lien</button>
        </form>
    <?php } ?>
    <?= $content ?>
</main>
</body>
</html>
