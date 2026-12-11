<h1>Nouvelle commande</h1>
<p>Une commande commence en brouillon. Vous ajoutez ensuite les produits un par un depuis son détail.</p>
<form method="post" action="/commandes"><?= \app\utils\Csrf::field() ?><button type="submit" class="btn">Créer le brouillon</button></form>
<p><a href="<?= e($listUrl) ?>">Retour aux commandes</a></p>
