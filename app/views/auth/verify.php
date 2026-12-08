<?php /** @var string $token @var bool $valid */ ?>
<div class="auth">
<h1>Confirmer mon adresse e-mail</h1>
<?php if (!$valid) { ?>
    <p class="flash flash-error" role="alert">Ce lien est invalide ou a expiré.</p>
    <p><a class="btn" href="<?= !empty($currentUser) ? '/profil' : '/login' ?>"><?= !empty($currentUser) ? 'Aller à mon profil' : 'Se connecter' ?></a></p>
<?php } else { ?>
    <p>Un clic suffit pour confirmer que cette adresse est bien la vôtre.</p>
    <form class="form-panel" method="post" action="/verification/<?= e($token) ?>" data-loading="Confirmation…">
        <?= \app\utils\Csrf::field() ?>
        <button type="submit" class="btn">Confirmer mon adresse</button>
    </form>
<?php } ?>
</div>
