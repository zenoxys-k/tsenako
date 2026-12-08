<h1><?= e($title) ?></h1>
<?php foreach ($errors as $m) { ?><p><strong><?= e($m) ?></strong></p><?php } ?>
<form method="post" action="<?= e($action) ?>">
    <?= \app\utils\Csrf::field() ?>
    <p><label>Nom <input name="name" value="<?= e($old['name'] ?? '') ?>" required></label></p>
    <p><label>Description <textarea name="description"><?= e($old['description'] ?? '') ?></textarea></label></p>
    <button>Enregistrer</button> <a href="/categories">Annuler</a>
</form>
