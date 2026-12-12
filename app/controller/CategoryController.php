<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\AuditRepository;
use app\repository\CategoryRepository;
use app\service\CategoryService;
use app\utils\NotFoundException;
use app\utils\Session;
use app\utils\ValidationException;

/** Gestion des catégories : réservée aux administrateurs. */
class CategoryController extends BaseController
{
    private function service(): CategoryService
    {
        return new CategoryService(new CategoryRepository($this->db()), new AuditRepository($this->db()));
    }

    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        $this->render('categories/index', ['title' => t('Catégories', 'Categories'), 'categories' => $this->service()->all(), 'breadcrumbs' => [[t('Catégories', 'Categories'), null]]]);
    }

    public function createForm(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        $this->renderForm('Nouvelle catégorie', '/categories', null, [], []);
    }

    public function create(): void
    {
        $user = $this->requireAdmin();
        if (!$user || !$this->checkCsrf() || !$this->checkVerified()) {
            return;
        }
        $input = $this->input();
        try {
            $this->service()->create($input, $user);
        } catch (ValidationException $e) {
            $this->renderForm('Nouvelle catégorie', '/categories', null, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Catégorie créée.');
        $this->app->redirect('/categories');
    }

    public function editForm(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        try {
            $category = $this->service()->get((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->renderForm('Modifier la catégorie', '/categories/' . $category->id . '/modifier', $category->id, [], [
            'name' => $category->name, 'description' => $category->description,
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireAdmin();
        if (!$user || !$this->checkCsrf() || !$this->checkVerified()) {
            return;
        }
        $input = $this->input();
        try {
            $this->service()->update((int) $id, $input, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ValidationException $e) {
            $this->renderForm('Modifier la catégorie', '/categories/' . (int) $id . '/modifier', (int) $id, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Catégorie modifiée.');
        $this->app->redirect('/categories');
    }

    public function deleteConfirm(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        try {
            $category = $this->service()->get((int) $id);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $this->render('categories/delete', ['title' => 'Supprimer la catégorie', 'category' => $category, 'errors' => [], 'breadcrumbs' => [['Catégories', '/categories'], ['Supprimer', null]]]);
    }

    public function delete(string $id): void
    {
        $user = $this->requireAdmin();
        if (!$user || !$this->checkCsrf() || !$this->checkVerified()) {
            return;
        }
        try {
            $this->service()->delete((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ValidationException $e) {
            // Catégorie encore utilisée : on réaffiche la confirmation avec le message.
            $this->render('categories/delete', [
                'title' => 'Supprimer la catégorie', 'category' => $this->service()->get((int) $id), 'errors' => $e->errors(),
                'breadcrumbs' => [['Catégories', '/categories'], ['Supprimer', null]],
            ], 422);
            return;
        }
        Session::flash('success', 'Catégorie déplacée dans la corbeille.');
        $this->app->redirect('/categories');
    }

    private function renderForm(string $title, string $action, ?int $categoryId, array $errors, array $old): void
    {
        $this->render('categories/form', [
            'title' => $title, 'action' => $action, 'categoryId' => $categoryId, 'errors' => $errors, 'old' => $old,
            'breadcrumbs' => [['Catégories', '/categories'], [$categoryId ? 'Modifier' : 'Nouvelle catégorie', null]],
        ], $errors ? 422 : 200);
    }
}
