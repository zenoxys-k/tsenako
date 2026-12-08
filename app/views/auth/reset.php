<?php
/**
 * @var string $token
 * @var array  $errors
 * @var bool   $valid  le lien est-il encore utilisable ?
 */
?>
<div class="auth">
<h1>Nouveau mot de passe</h1>

<?php if (!$valid) { ?>
    <p class="flash flash-error" role="alert">Ce lien est invalide ou a expiré.</p>
    <p><a class="btn" href="/mot-de-passe-oublie">Faire une nouvelle demande</a></p>
<?php } else { ?>
<form class="form-panel" method="post" action="/reinitialiser/<?= e($token) ?>" novalidate data-loading="Enregistrement…">
    <?= \app\utils\Csrf::field() ?>

    <?php if (isset($errors['form'])) { ?><p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p><?php } ?>

    <div class="field">
        <label for="new_password">Nouveau mot de passe</label>
        <input id="new_password" name="new_password" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <small>8 caractères minimum, avec au moins une lettre et un chiffre.</small>
        <?php if (isset($errors['new_password'])) { ?><p class="error"><?= e($errors['new_password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="new_password_confirm">Confirmer le mot de passe</label>
        <input id="new_password_confirm" name="new_password_confirm" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <?php if (isset($errors['new_password_confirm'])) { ?><p class="error"><?= e($errors['new_password_confirm']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn">Changer le mot de passe</button>
</form>
<?php } ?>
</div>
