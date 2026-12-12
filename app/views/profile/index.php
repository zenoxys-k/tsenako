<?php
/**
 * @var \app\model\User $user
 * @var array $errors
 * @var array $old
 */
?>
<div class="auth">
<h1><?= e(t('profile.title')) ?></h1>

<?php if (isset($errors['form'])) { ?><p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p><?php } ?>
<p><?= e(t('profile.role')) ?> : <?= e($user->roleLabel()) ?></p>

<h2><?= e(t('prefs.title')) ?></h2>
<form class="form-panel" method="post" action="/profil/preferences" novalidate data-loading="<?= e(t('profile.saving')) ?>">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="language"><?= e(t('prefs.language')) ?></label>
        <select id="language" name="language">
            <?php foreach (\app\model\UserPreference::LANGUAGES as $code) { ?>
                <option value="<?= e($code) ?>"<?= $user->language === $code ? ' selected' : '' ?>><?= e(t('prefs.lang.' . $code)) ?></option>
            <?php } ?>
        </select>
        <?php if (isset($errors['language'])) { ?><p class="error" role="alert"><?= e($errors['language']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="notifications">
            <input id="notifications" name="notifications" type="checkbox" value="1"<?= $user->notificationsEnabled ? ' checked' : '' ?>>
            <?= e(t('prefs.notifications')) ?>
        </label>
    </div>
    <p><small><?= e(t('prefs.hint')) ?></small></p>

    <button type="submit" class="btn"><?= e(t('prefs.save')) ?></button>
</form>

<h2>Informations personnelles</h2>
<?php if ($user->pendingEmail !== null) { ?>
    <p class="notice">En attente de confirmation : <?= e($user->pendingEmail) ?>. Votre adresse actuelle reste active.</p>
    <form method="post" action="/verification/renvoyer" class="inline">
        <?= \app\utils\Csrf::field() ?><button type="submit" class="btn btn-secondary">Renvoyer le lien</button>
    </form>
    <form method="post" action="/profil/email/annuler" class="inline">
        <?= \app\utils\Csrf::field() ?><button type="submit" class="btn btn-secondary">Annuler le changement</button>
    </form>
<?php } ?>
<form class="form-panel" method="post" action="/profil" novalidate data-loading="Enregistrement…">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="name">Nom</label>
        <input id="name" name="name" minlength="2" maxlength="120" type="text" value="<?= e($old['name'] ?? $user->name) ?>" required autocomplete="name">
        <?php if (isset($errors['name'])) { ?><p class="error" role="alert"><?= e($errors['name']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="email">E-mail</label>
        <input id="email" name="email" maxlength="190" type="email" value="<?= e($old['email'] ?? $user->email) ?>" required autocomplete="email">
        <?php if (isset($errors['email'])) { ?><p class="error" role="alert"><?= e($errors['email']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="password">Mot de passe actuel</label>
        <input id="password" name="password" maxlength="72" type="password" autocomplete="current-password">
        <small>Nécessaire uniquement si vous changez d'e-mail.</small>
        <?php if (isset($errors['password'])) { ?><p class="error" role="alert"><?= e($errors['password']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
</form>

<h2>Changer le mot de passe</h2>
<form class="form-panel" method="post" action="/profil/mot-de-passe" novalidate data-loading="Enregistrement…">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="current_password">Ancien mot de passe</label>
        <input id="current_password" name="current_password" maxlength="72" type="password" required autocomplete="current-password">
        <?php if (isset($errors['current_password'])) { ?><p class="error" role="alert"><?= e($errors['current_password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="new_password">Nouveau mot de passe</label>
        <input id="new_password" name="new_password" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <small>8 caractères minimum, avec au moins une lettre et un chiffre.</small>
        <?php if (isset($errors['new_password'])) { ?><p class="error" role="alert"><?= e($errors['new_password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="new_password_confirm">Confirmer le nouveau mot de passe</label>
        <input id="new_password_confirm" name="new_password_confirm" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <?php if (isset($errors['new_password_confirm'])) { ?><p class="error" role="alert"><?= e($errors['new_password_confirm']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn">Changer le mot de passe</button>
</form>
</div>
