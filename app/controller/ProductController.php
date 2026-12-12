<?php
declare(strict_types=1);

namespace app\controller;

use app\model\ProductFilter;
use app\repository\AuditRepository;
use app\repository\CategoryRepository;
use app\repository\ProductRepository;
use app\repository\StockMovementRepository;
use app\service\ProductService;
use app\utils\ForbiddenException;
use app\utils\NotFoundException;
use app\utils\Session;
use app\utils\ValidationException;

/**
 * Produits : catalogue (utilisateur connecté), création, modification, suppression vers la corbeille.
 * Un utilisateur gère ses produits ; un administrateur gère ceux de tous (droits vérifiés dans ProductService).
 */
class ProductController extends BaseController
{
    private function service(): ProductService
    {
        $db = $this->db();
        return new ProductService(new ProductRepository($db), new CategoryRepository($db), new AuditRepository($db), new StockMovementRepository($db));
    }

    /** Adresse de la liste avec la dernière recherche, les filtres et le tri de l'utilisateur. */
    private function listUrl(): string
    {
        $query = (string) ($_SESSION['products_list'] ?? '');
        return '/produits' . ($query !== '' ? '?' . $query : '');
    }

    public function index(): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        $filter = ProductFilter::fromQuery($this->app->request()->query->getData());
        $data = $this->service()->search($filter, $user);
        // On garde la recherche, les filtres et le tri : les liens « Retour à la liste » les retrouvent.
        $_SESSION['products_list'] = http_build_query($filter->toQuery());
        $this->render('products/index', ['title' => t('Produits', 'Products'), 'breadcrumbs' => [[t('Produits', 'Products'), null]]] + $data);
    }

    public function show(string $id): void
    {
        if (!$this->requireUser()) {
            return;
        }
        try {
            $product = $this->service()->get((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->render('products/show', [
            'title'       => $product->name,
            'product'     => $product,
            'history'     => $this->service()->history($product->id),
            'movements'   => $this->service()->movements($product->id),
            'listUrl'     => $this->listUrl(),
            'breadcrumbs' => [['Produits', $this->listUrl()], [$product->name, null]],
        ]);
    }

    public function createForm(): void
    {
        if (!$this->requireUser()) {
            return;
        }
        // Valeurs par défaut : un nouveau produit commence à 0 en stock, avec le seuil d'alerte de la base.
        $this->renderForm('Nouveau produit', '/produits', null, [], ['price' => '0', 'stock' => '0', 'min_stock' => '5']);
    }

    public function create(): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf() || !$this->checkVerified()) {
            return;
        }
        $input = $this->input();
        try {
            $id = $this->service()->create($input, $user);
        } catch (ValidationException $e) {
            $this->renderForm('Nouveau produit', '/produits', null, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Produit créé.');
        $this->app->redirect('/produits/' . $id);
    }

    public function editForm(string $id): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        try {
            $product = $this->service()->getEditable((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        // Valeurs de départ du formulaire = valeurs actuelles du produit.
        $this->renderForm('Modifier le produit', '/produits/' . $product->id . '/modifier', $product->id, [], [
            'name' => $product->name, 'sku' => $product->sku, 'description' => $product->description,
            'price' => $product->price, 'stock' => $product->stock, 'min_stock' => $product->minStock,
            'category_id' => $product->categoryId, 'stock_seen' => $product->stock,
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf() || !$this->checkVerified()) {
            return;
        }
        $input = $this->input();
        try {
            $this->service()->update((int) $id, $input, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        } catch (ValidationException $e) {
            $this->renderForm('Modifier le produit', '/produits/' . (int) $id . '/modifier', (int) $id, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Produit modifié.');
        $this->app->redirect('/produits/' . (int) $id);
    }

    /** Page de confirmation (GET : n'efface rien, elle affiche seulement un formulaire POST). */
    public function deleteConfirm(string $id): void
    {
        $user = $this->requireUser();
        if (!$user) {
            return;
        }
        try {
            $product = $this->service()->getEditable((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        $this->render('products/delete', [
            'title' => 'Supprimer le produit', 'product' => $product,
            'breadcrumbs' => [['Produits', $this->listUrl()], [$product->name, '/produits/' . $product->id], ['Supprimer', null]],
        ]);
    }

    public function delete(string $id): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf() || !$this->checkVerified()) {
            return;
        }
        try {
            $this->service()->delete((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        Session::flash('success', 'Produit déplacé dans la corbeille. Vous pouvez le restaurer depuis la corbeille.');
        $this->app->redirect($this->listUrl());
    }

    /** Affiche le formulaire commun création / modification (erreurs par champ + valeurs ressaisies). */
    private function renderForm(string $title, string $action, ?int $productId, array $errors, array $old): void
    {
        $crumbs = [['Produits', $this->listUrl()]];
        if ($productId) {
            $crumbs[] = ['Détail du produit', '/produits/' . $productId];
            $crumbs[] = ['Modifier', null];
        } else {
            $crumbs[] = ['Nouveau produit', null];
        }
        $this->render('products/form', [
            'breadcrumbs' => $crumbs,
            'listUrl'    => $this->listUrl(),
            'title'      => $title,
            'action'     => $action,
            'productId'  => $productId,
            'errors'     => $errors,
            'old'        => $old,
            'categories' => $this->service()->categories(),
        ], $errors ? 422 : 200);
    }
}
