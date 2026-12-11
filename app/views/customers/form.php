<?php
/**
 * @var string $title
 * @var string $action
 * @var array $errors
 * @var array $old
 */
?>
<h1><?= e($title) ?></h1>
<form class="form-panel" method="post" action="<?= e($action) ?>" novalidate data-loading="Enregistrement…">
    <?= \app\utils\Csrf::field() ?>
    <div class="field">
        <label for="name">Nom</label>
        <input id="name" name="name" type="text" required minlength="<?= \app\model\Customer::NAME_MIN ?>" maxlength="<?= \app\model\Customer::NAME_MAX ?>" value="<?= e($old['name'] ?? '') ?>" autocomplete="off"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['name'])) { ?><p class="error" role="alert"><?= e($errors['name']) ?></p><?php } ?>
    </div>
    <div class="field">
        <label for="email">E-mail <small>(facultatif)</small></label>
        <input id="email" name="email" type="email" maxlength="<?= \app\model\Customer::EMAIL_MAX ?>" value="<?= e($old['email'] ?? '') ?>" autocomplete="off"<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['email'])) { ?><p class="error" role="alert"><?= e($errors['email']) ?></p><?php } ?>
    </div>
    <div class="field">
        <label for="phone">Téléphone <small>(facultatif)</small></label>
        <input id="phone" name="phone" type="tel" maxlength="<?= \app\model\Customer::PHONE_MAX ?>" value="<?= e($old['phone'] ?? '') ?>" autocomplete="off"<?= isset($errors['phone']) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['phone'])) { ?><p class="error" role="alert"><?= e($errors['phone']) ?></p><?php } ?>
    </div>
    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-secondary" href="/clients">Annuler</a>
</form>
