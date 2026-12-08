<h1>Inscription</h1>
<form method="post" action="/register" novalidate>
    <p>
        <label for="name">Nom</label><br>
        <input id="name" name="name" type="text" value="<?= e($old['name'] ?? '') ?>" required>
        <?php if (isset($errors['name'])) { ?><br><strong><?= e($errors['name']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="email">E-mail</label><br>
        <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required>
        <?php if (isset($errors['email'])) { ?><br><strong><?= e($errors['email']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="password">Mot de passe (8 caractères minimum)</label><br>
        <input id="password" name="password" type="password" required>
        <?php if (isset($errors['password'])) { ?><br><strong><?= e($errors['password']) ?></strong><?php } ?>
    </p>
    <p>
        <label for="password_confirm">Confirmer le mot de passe</label><br>
        <input id="password_confirm" name="password_confirm" type="password" required>
        <?php if (isset($errors['password_confirm'])) { ?><br><strong><?= e($errors['password_confirm']) ?></strong><?php } ?>
    </p>
    <button type="submit">Créer mon compte</button>
</form>
<p>Déjà inscrit ? <a href="/login">Se connecter</a></p>
