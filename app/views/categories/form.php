<h1><?= e($title) ?></h1>
<form method="post" action="<?= e($action) ?>">
    <?= \app\utils\Csrf::field() ?>
    <p><label>Nom <input name="name" value="<?= e($old['name'] ?? '') ?>" required minlength="2" maxlength="<?= \app\model\Category::NAME_MAX ?>"></label>
        <?php if (isset($errors['name'])) { ?><br><strong role="alert"><?= e($errors['name']) ?></strong><?php } ?></p>
    <p><label>Description <textarea name="description" maxlength="<?= \app\model\Category::DESCRIPTION_MAX ?>"><?= e($old['description'] ?? '') ?></textarea></label>
        <?php if (isset($errors['description'])) { ?><br><strong role="alert"><?= e($errors['description']) ?></strong><?php } ?></p>
    <button class="btn">Enregistrer</button> <a class="btn btn-secondary" href="/categories">Annuler</a>
</form>
