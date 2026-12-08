<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\{AuditRepository, CategoryRepository, ProductRepository};
use app\service\ProductService;
use app\utils\{ForbiddenException, NotFoundException, Session};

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
        $this->render('products/trash', ['title' => 'Corbeille'] + $this->service()->trash($user, $page));
    }
    public function restore(string $id): void { $this->act('restore', (int) $id, 'Produit restauré.'); }
    public function purge(string $id): void { $this->act('purge', (int) $id, 'Produit supprimé définitivement.'); }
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
        }
        Session::flash('success', $message);
        $this->app->redirect('/corbeille');
    }
}
