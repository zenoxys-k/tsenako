<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\{AuditRepository, CategoryRepository, ProductRepository};
use app\service\ProductService;
use app\utils\{ForbiddenException, NotFoundException, Session, ValidationException};

class TrashController extends BaseController
{
    private function service(): ProductService
    {
        $db = $this->db();
        return new ProductService(new ProductRepository($db), new CategoryRepository($db), new AuditRepository($db));
    }
    public function index(): void
    {
        if (!$user = $this->requireUser()) {
            return;
        }
        $page = (int) ($this->app->request()->query['page'] ?? 1);
        $data = $this->service()->trash($user, $page);
        $_SESSION['trash_page'] = $data['page'];   // pour revenir à la même page après une action
        $this->render('products/trash', ['title' => 'Corbeille', 'breadcrumbs' => [['Produits', '/produits'], ['Corbeille', null]]] + $data);
    }
    public function restore(string $id): void { $this->act('restore', (int) $id, 'Produit restauré.'); }
    public function purge(string $id): void { $this->act('purge', (int) $id, 'Produit supprimé définitivement.'); }
    private function backToTrash(): void
    {
        $page = (int) ($_SESSION['trash_page'] ?? 1);
        $this->app->redirect($page > 1 ? '/corbeille?page=' . $page : '/corbeille');
    }
    private function act(string $method, int $id, string $message): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        try {
            $this->service()->$method($id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        } catch (ValidationException $e) {
            Session::flash('error', array_values($e->errors())[0]);
            $this->backToTrash();
            return;
        }
        Session::flash('success', $message);
        $this->backToTrash();
    }
}
