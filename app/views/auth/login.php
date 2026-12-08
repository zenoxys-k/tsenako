<h1>Connexion</h1>
<form method="post" action="/login" novalidate>
    <?php if (isset($errors['form'])) { ?><p><strong><?= e($errors['form']) ?></strong></p><?php } ?>
    <p>
        <label for="email">E-mail</label><br>
        <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required>
        <?php if (isset($errors['email'])) { ?><br><strong><?= e($errors['email']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="password">Mot de passe</label><br>
        <input id="password" name="password" type="password" required>
        <?php if (isset($errors['password'])) { ?><br><strong><?= e($errors['password']) ?></strong><?php } ?>
    </p>
    <button type="submit">Se connecter</button>
</form>
<p>Pas encore de compte ? <a href="/register">S'inscrire</a></p>
