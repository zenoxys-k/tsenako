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
</head>
<body>
<header>
    <strong>Tsenako</strong>
    <nav>
        <a href="/">Accueil</a>
        <a href="/produits">Produits</a>
        <?php if ($currentUser) { ?>
            <span>Connecté : <?= e($currentUser->name) ?></span>
            <a href="/commandes">Mes commandes</a>
            <!-- Déconnexion en POST -->
            <form method="post" action="/logout" style="display:inline">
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
    <?= $content ?>
</main>
</body>
</html>
