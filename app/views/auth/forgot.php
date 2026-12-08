<div class="auth">
<h1>Mot de passe oublié</h1>
<p>Saisissez l'adresse e-mail de votre compte. Si elle existe, nous vous envoyons un lien pour choisir un nouveau mot de passe.</p>
<form class="form-panel" method="post" action="/mot-de-passe-oublie" novalidate data-loading="Envoi en cours…">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" required autocomplete="email">
        <?php if (isset($errors['email'])) { ?><p class="error" role="alert"><?= e($errors['email']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn">Envoyer le lien</button>
    <a class="btn btn-secondary" href="/login">Annuler</a>
</form>
</div>
