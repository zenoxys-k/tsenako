<?php
/**
 * @var \app\model\User $user
 * @var array $errors
 * @var array $old
 */
?>
<div class="auth">
<h1><?= e(t('Mon profil', 'My profile')) ?></h1>

<?php if (isset($errors['form'])) { ?><p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p><?php } ?>
<p><?= e(t('Rôle', 'Role')) ?> : <?= e($user->isAdmin() ? t('Administrateur', 'Administrator') : t('Utilisateur', 'User')) ?></p>

<h2><?= e(t('Préférences', 'Preferences')) ?></h2>
<form class="form-panel" method="post" action="/profil/preferences/langue" data-loading="<?= e(t('Enregistrement…', 'Saving…')) ?>">
    <?= \app\utils\Csrf::field() ?>
    <div class="field">
        <label for="language"><?= e(t('Langue de l’interface', 'Interface language')) ?></label>
        <select id="language" name="language" required>
            <option value="fr" <?= ($old['language'] ?? $user->language) === 'fr' ? 'selected' : '' ?>>Français</option>
            <option value="en" <?= ($old['language'] ?? $user->language) === 'en' ? 'selected' : '' ?>>English</option>
        </select>
        <?php if (isset($errors['language'])) { ?><p class="error" role="alert"><?= e($errors['language']) ?></p><?php } ?>
    </div>
    <button type="submit" class="btn"><?= e(t('Enregistrer la langue', 'Save language')) ?></button>
</form>

<h3><?= e(t('Notifications de stock', 'Stock notifications')) ?></h3>
<p><?= e(t('Recevez une alerte sur cette application lorsque des produits sont en rupture ou sous leur seuil minimal.', 'Show an in-app alert when products are out of stock or below their minimum level.')) ?></p>
<form class="form-panel" method="post" action="/profil/preferences/notifications" data-loading="<?= e(t('Enregistrement…', 'Saving…')) ?>">
    <?= \app\utils\Csrf::field() ?>
    <input type="hidden" name="notifications" value="0">
    <label class="check">
        <input type="checkbox" name="notifications" value="1" <?= (string) ($old['notifications'] ?? ($user->notificationsEnabled ? '1' : '0')) === '1' ? 'checked' : '' ?>>
        <?= e(t('Activer les notifications', 'Enable notifications')) ?>
    </label>
    <?php if (isset($errors['notifications'])) { ?><p class="error" role="alert"><?= e($errors['notifications']) ?></p><?php } ?>
    <button type="submit" class="btn"><?= e(t('Enregistrer les notifications', 'Save notifications')) ?></button>
</form>

<h2><?= e(t('Informations personnelles', 'Personal information')) ?></h2>
<?php if ($user->pendingEmail !== null) { ?>
    <p class="notice"><?= e(t('En attente de confirmation :', 'Waiting for confirmation:')) ?> <?= e($user->pendingEmail) ?>. <?= e(t('Votre adresse actuelle reste active.', 'Your current address remains active.')) ?></p>
    <form method="post" action="/verification/renvoyer" class="inline">
        <?= \app\utils\Csrf::field() ?><button type="submit" class="btn btn-secondary"><?= e(t('Renvoyer le lien', 'Resend the link')) ?></button>
    </form>
    <form method="post" action="/profil/email/annuler" class="inline">
        <?= \app\utils\Csrf::field() ?><button type="submit" class="btn btn-secondary"><?= e(t('Annuler le changement', 'Cancel the change')) ?></button>
    </form>
<?php } ?>
<form class="form-panel" method="post" action="/profil" novalidate data-loading="<?= e(t('Enregistrement…', 'Saving…')) ?>">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="name"><?= e(t('Nom', 'Name')) ?></label>
        <input id="name" name="name" minlength="2" maxlength="120" type="text" value="<?= e($old['name'] ?? $user->name) ?>" required autocomplete="name">
        <?php if (isset($errors['name'])) { ?><p class="error" role="alert"><?= e($errors['name']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="email"><?= e(t('E-mail', 'Email')) ?></label>
        <input id="email" name="email" maxlength="190" type="email" value="<?= e($old['email'] ?? $user->email) ?>" required autocomplete="email">
        <?php if (isset($errors['email'])) { ?><p class="error" role="alert"><?= e($errors['email']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="password"><?= e(t('Mot de passe actuel', 'Current password')) ?></label>
        <input id="password" name="password" maxlength="72" type="password" autocomplete="current-password">
        <small><?= e(t('Nécessaire uniquement si vous changez d’e-mail.', 'Required only when changing your email.')) ?></small>
        <?php if (isset($errors['password'])) { ?><p class="error" role="alert"><?= e($errors['password']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn"><?= e(t('Enregistrer', 'Save')) ?></button>
</form>

<h2><?= e(t('Changer le mot de passe', 'Change password')) ?></h2>
<form class="form-panel" method="post" action="/profil/mot-de-passe" novalidate data-loading="<?= e(t('Enregistrement…', 'Saving…')) ?>">
    <?= \app\utils\Csrf::field() ?>

    <div class="field">
        <label for="current_password"><?= e(t('Ancien mot de passe', 'Current password')) ?></label>
        <input id="current_password" name="current_password" maxlength="72" type="password" required autocomplete="current-password">
        <?php if (isset($errors['current_password'])) { ?><p class="error" role="alert"><?= e($errors['current_password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="new_password"><?= e(t('Nouveau mot de passe', 'New password')) ?></label>
        <input id="new_password" name="new_password" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <small><?= e(t('8 caractères minimum, avec au moins une lettre et un chiffre.', 'At least 8 characters, including one letter and one number.')) ?></small>
        <?php if (isset($errors['new_password'])) { ?><p class="error" role="alert"><?= e($errors['new_password']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="new_password_confirm"><?= e(t('Confirmer le nouveau mot de passe', 'Confirm new password')) ?></label>
        <input id="new_password_confirm" name="new_password_confirm" minlength="8" maxlength="72" type="password" required autocomplete="new-password">
        <?php if (isset($errors['new_password_confirm'])) { ?><p class="error" role="alert"><?= e($errors['new_password_confirm']) ?></p><?php } ?>
    </div>

    <button type="submit" class="btn"><?= e(t('Changer le mot de passe', 'Change password')) ?></button>
</form>
</div>
