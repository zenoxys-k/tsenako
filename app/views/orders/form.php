<h1>Nouvelle commande</h1>
<p>Une commande commence en brouillon. Vous pourrez ensuite ajouter chaque produit séparément depuis son détail.</p>
<form method="post" action="/commandes"><?= \\app\\utils\\Csrf::field() ?><button type="submit">Créer le brouillon</button></form>
<p><a href="/commandes">Retour à mes commandes</a></p>
