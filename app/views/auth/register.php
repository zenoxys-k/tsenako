<div class="auth">
<h1>Inscription</h1>
<form class="form-panel" method="post" action="/register" novalidate data-loading="Création du compte…">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="name">Nom</label>
        <input id="name" name="name" minlength="2" maxlength="120" type="text" value="<?= e($old['name'] ?? '') ?>" required autocomplete="name">
        <?php if (isset($errors['name'])) { ?><p class="error"><?= e($errors['name']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="email">E-mail</label>
        <input id="email" name="email" maxlength="190" type="email" value="<?= e($old['email'] ?? '') ?>" required autocomplete="email">
        <?php if (isset($errors['email'])) { ?><p class="error"><?= e($errors['email']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <small>8 caractères minimum, avec au moins une lettre et un chiffre.</small>
        <?php if (isset($errors['password'])) { ?><p class="error"><?= e($errors['password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="password_confirm">Confirmer le mot de passe</label>
        <input id="password_confirm" name="password_confirm" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <?php if (isset($errors['password_confirm'])) { ?><p class="error"><?= e($errors['password_confirm']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn">Créer mon compte</button>
</form>
<p>Déjà inscrit ? <a href="/login">Se connecter</a></p>
</div>
