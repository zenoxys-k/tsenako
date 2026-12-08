<?php
/**
 * Formulaire commun création / modification.
 * @var string $action     URL du POST
 * @var array  $errors     erreurs par champ
 * @var array  $old        valeurs à réafficher
 */
?>
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" novalidate>
    <p>
        <label for="name">Nom</label><br>
        <input id="name" name="name" type="text" value="<?= e($old['name'] ?? '') ?>" required>
        <?php if (isset($errors['name'])) { ?><br><strong><?= e($errors['name']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="sku">SKU (référence unique : majuscules, chiffres, - ou _)</label><br>
        <input id="sku" name="sku" type="text" value="<?= e($old['sku'] ?? '') ?>" required>
        <?php if (isset($errors['sku'])) { ?><br><strong><?= e($errors['sku']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="description">Description (facultative)</label><br>
        <textarea id="description" name="description" rows="4" cols="40"><?= e($old['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])) { ?><br><strong><?= e($errors['description']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="price">Prix (Ariary)</label><br>
        <input id="price" name="price" type="text" inputmode="numeric" value="<?= e($old['price'] ?? '') ?>" required>
        <?php if (isset($errors['price'])) { ?><br><strong><?= e($errors['price']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="stock">Stock</label><br>
        <input id="stock" name="stock" type="text" inputmode="numeric" value="<?= e($old['stock'] ?? '') ?>" required>
        <?php if (isset($errors['stock'])) { ?><br><strong><?= e($errors['stock']) ?></strong><?php } ?>
    </p>
    <button type="submit">Enregistrer</button>
    <a href="<?= $productId ? '/produits/' . e($productId) : '/produits' ?>">Annuler</a>
</form>
