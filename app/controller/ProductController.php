<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\ProductRepository;
use app\service\ProductService;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/** Produits : liste paginée, détail, création, modification, suppression avec confirmation. */
class ProductController extends BaseController
{
    private function service(): ProductService
    {
        return new ProductService(new ProductRepository($this->db()));
    }

    public function index(): void
    {
        $page = (int) ($this->app->request()->query['page'] ?? 1);
        $data = $this->service()->page($page);
        $this->render('products/index', ['title' => 'Produits'] + $data);
    }

    public function show(string $id): void
    {
        try {
            $product = $this->service()->get((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->render('products/show', ['title' => $product->name, 'product' => $product]);
    }

    public function createForm(): void
    {
        $this->renderForm('Nouveau produit', '/produits', null, [], ['price' => '0', 'stock' => '0']);
    }

    public function create(): void
    {
        $input = $this->input();
        try {
            $id = $this->service()->create($input);
        } catch (ValidationException $e) {
            $this->renderForm('Nouveau produit', '/produits', null, $e->errors(), $input);
            return;
        }
        $this->app->redirect('/produits/' . $id);
    }

    public function editForm(string $id): void
    {
        try {
            $product = $this->service()->get((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        // Valeurs de départ du formulaire = valeurs actuelles du produit.
        $this->renderForm('Modifier le produit', '/produits/' . $product->id . '/modifier', $product->id, [], [
            'name' => $product->name, 'sku' => $product->sku, 'description' => $product->description,
            'price' => $product->price, 'stock' => $product->stock,
        ]);
    }

    public function update(string $id): void
    {
        $input = $this->input();
        try {
            $this->service()->update((int) $id, $input);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ValidationException $e) {
            $this->renderForm('Modifier le produit', '/produits/' . (int) $id . '/modifier', (int) $id, $e->errors(), $input);
            return;
        }
        $this->app->redirect('/produits/' . (int) $id);
    }

    /** Page de confirmation (GET : n'efface rien, elle affiche seulement un formulaire POST). */
    public function deleteConfirm(string $id): void
    {
        try {
            $product = $this->service()->get((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->render('products/delete', ['title' => 'Supprimer le produit', 'product' => $product]);
    }

    public function delete(string $id): void
    {
        try {
            $this->service()->delete((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->app->redirect('/produits');
    }

    /** Formulaire commun création / modification (erreurs par champ + valeurs ressaisies). */
    private function renderForm(string $title, string $action, ?int $productId, array $errors, array $old): void
    {
        $this->render('products/form', [
            'title'     => $title,
            'action'    => $action,
            'productId' => $productId,
            'errors'    => $errors,
            'old'       => $old,
        ], $errors ? 422 : 200);
    }
}
