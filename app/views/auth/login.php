<div class="auth">
<h1><?= e(t('login.title')) ?></h1>
<form class="form-panel" method="post" action="/login" novalidate data-loading="<?= e(t('login.loading')) ?>">
    <?= \app\utils\Csrf::field() ?>

    <?php if (isset($errors['form'])) { ?><p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p><?php } ?>

    <div class="field">
        <label for="email"><?= e(t('login.email')) ?></label>
        <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required autocomplete="email">
        <?php if (isset($errors['email'])) { ?><p class="error"><?= e($errors['email']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="password"><?= e(t('login.password')) ?></label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <?php if (isset($errors['password'])) { ?><p class="error"><?= e($errors['password']) ?></p><?php } ?>
        <small><a href="/mot-de-passe-oublie"><?= e(t('login.forgot')) ?></a></small>
    </div>

    <button type="submit" class="btn"><?= e(t('login.submit')) ?></button>
</form>
<p><?= e(t('login.no_account')) ?> <a href="/register"><?= e(t('login.register_link')) ?></a></p>
</div>
