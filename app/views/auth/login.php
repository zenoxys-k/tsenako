<div class="auth">
<h1>Connexion</h1>
<form class="form-panel" method="post" action="/login" novalidate data-loading="Connexion…">
    <?= \app\utils\Csrf::field() ?>

    <?php if (isset($errors['form'])) { ?><p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p><?php } ?>

    <div class="field">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required autocomplete="email">
        <?php if (isset($errors['email'])) { ?><p class="error"><?= e($errors['email']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <?php if (isset($errors['password'])) { ?><p class="error"><?= e($errors['password']) ?></p><?php } ?>
        <small><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></small>
    </div>

    <button type="submit" class="btn">Se connecter</button>
</form>
<p>Pas encore de compte ? <a href="/register">S'inscrire</a></p>
</div>
