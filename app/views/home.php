<h1>Tsenako</h1>
<p>Gestion du catalogue de produits du magasin.</p>
<p>
    <a href="/produits">Voir les produits</a>
    <?php if (empty($currentUser)) { ?>
        · <a href="/register">Créer un compte</a>
        · <a href="/login">Se connecter</a>
    <?php } ?>
</p>
