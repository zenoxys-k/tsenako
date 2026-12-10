<?php
/**
 * Formulaire commun création / modification.
 * @var string $action     URL du POST
 * @var array  $errors     erreurs par champ
 * @var array  $old        valeurs à réafficher
 * @var array  $categories liste des catégories (id, name)
 * @var string $listUrl    liste des produits (recherche et filtres conservés)
 */
?>
<h1><?= e($title) ?></h1>

<?php if ($errors) { ?>
    <!-- Résumé des erreurs : chaque message renvoie au champ concerné -->
    <div class="error-summary" role="alert" tabindex="-1">
        <strong>Le formulaire contient <?= e(count($errors)) ?> erreur(s). Rien n'a été enregistré.</strong>
        <ul>
            <?php foreach ($errors as $field => $message) { ?>
                <li><a href="#<?= e($field) ?>"><?= e($message) ?></a></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<form class="form-panel" method="post" action="<?= e($action) ?>" novalidate data-loading="Enregistrement…">
    <?= \app\utils\Csrf::field() ?>
    <?php if ($productId) { ?>
        <!-- Stock au moment où le formulaire a été ouvert : s'il n'est pas modifié ici, une vente faite entre-temps n'est pas écrasée. -->
        <input type="hidden" name="stock_seen" value="<?= e($old['stock_seen'] ?? '') ?>">
    <?php } ?>

    <div class="field">
        <label for="name">Nom</label>
        <input id="name" name="name" minlength="2" maxlength="120" type="text" value="<?= e($old['name'] ?? '') ?>" required>
        <?php if (isset($errors['name'])) { ?><p class="error"><?= e($errors['name']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="sku">SKU (référence unique)</label>
        <input id="sku" name="sku" minlength="2" maxlength="40" pattern="\s*[A-Za-z0-9_\-]+\s*" type="text" value="<?= e($old['sku'] ?? '') ?>" required>
        <small>Majuscules, chiffres, - ou _ (2 à 40 caractères).</small>
        <?php if (isset($errors['sku'])) { ?><p class="error"><?= e($errors['sku']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="category_id">Catégorie</label>
        <select id="category_id" name="category_id" required>
            <option value="">— Choisir —</option>
            <?php foreach ($categories as $category) { ?>
                <option value="<?= e($category['id']) ?>" <?= (string) ($old['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php } ?>
        </select>
        <?php if (!$categories) { ?><p class="empty">Aucune catégorie disponible. <?php if ($currentUser->isAdmin()) { ?><a href="/categories/nouveau">Créez d’abord une catégorie</a>.<?php } else { ?>Demandez à un administrateur d’en créer une.<?php } ?></p><?php } ?>
        <?php if (isset($errors['category_id'])) { ?><p class="error"><?= e($errors['category_id']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="description">Description (facultative)</label>
        <textarea id="description" name="description" maxlength="1000" rows="4"><?= e($old['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])) { ?><p class="error"><?= e($errors['description']) ?></p><?php } ?>
    </div>

    <div class="field-row">
    <div class="field">
        <label for="price">Prix (Ariary)</label>
        <input id="price" name="price" pattern="[0-9]+" type="text" inputmode="numeric" value="<?= e($old['price'] ?? '') ?>" required>
        <?php if (isset($errors['price'])) { ?><p class="error"><?= e($errors['price']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="stock">Stock</label>
        <input id="stock" name="stock" pattern="[0-9]+" type="text" inputmode="numeric" value="<?= e($old['stock'] ?? '') ?>" required>
        <?php if ($productId) { ?><small>Une correction manuelle est inscrite dans les mouvements de stock. Pour entrer ou sortir des articles, utilisez un achat ou une vente.</small><?php } ?>
        <?php if (isset($errors['stock'])) { ?><p class="error"><?= e($errors['stock']) ?></p><?php } ?>
    </div>

    <div class="field">
        <label for="min_stock">Seuil d'alerte</label>
        <input id="min_stock" name="min_stock" pattern="[0-9]+" type="text" inputmode="numeric" value="<?= e($old['min_stock'] ?? '') ?>" required>
        <?php if (isset($errors['min_stock'])) { ?><p class="error"><?= e($errors['min_stock']) ?></p><?php } ?>
    </div>
    </div>

    <button type="submit" class="btn">Enregistrer</button>
    <a class="btn btn-secondary" href="<?= $productId ? '/produits/' . e($productId) : e($listUrl) ?>">Annuler</a>
</form>
