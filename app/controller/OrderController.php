<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\OrderRepository;
use app\repository\ProductRepository;
use app\service\OrderService;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/** Commandes personnelles : création, liste et détail. */
class OrderController extends BaseController
{
    private function service(): OrderService
    {
        return new OrderService(new OrderRepository($this->db()));
    }

    private function userId(): ?int
    {
        return $this->currentUser()->id ?? null;
    }

    public function index(): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        $this->render('orders/index', ['title' => 'Mes commandes', 'orders' => $this->service()->allForUser($userId)]);
    }

    public function createForm(): void
    {
        if ($this->userId() === null) { $this->app->redirect('/login'); return; }
        $products = (new ProductRepository($this->db()))->findAvailable();
        $this->render('orders/form', ['title' => 'Nouvelle commande', 'products' => $products, 'errors' => [], 'old' => ['quantity' => '1']]);
    }

    public function create(): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        if (!$this->checkCsrf()) { return; }
        $input = $this->input();
        try {
            $id = $this->service()->create($userId, $input);
        } catch (ValidationException $e) {
            $this->render('orders/form', ['title' => 'Nouvelle commande', 'products' => (new ProductRepository($this->db()))->findAvailable(), 'errors' => $e->errors(), 'old' => $input], 422);
            return;
        } catch (\DomainException $e) {
            $this->render('orders/form', ['title' => 'Nouvelle commande', 'products' => (new ProductRepository($this->db()))->findAvailable(), 'errors' => ['form' => $e->getMessage()], 'old' => $input], 422);
            return;
        }
        $this->app->redirect('/commandes/' . $id);
    }

    public function show(string $id): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        try {
        $data = $this->service()->getForUser((int) $id, $userId);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $data += (new OrderRepository($this->db()))->findWithCustomer((int) $id) ?? [];
        $data['products'] = (new ProductRepository($this->db()))->findAvailable();
        $data['statusError'] = $_SESSION['order_status_error'] ?? null;
        unset($_SESSION['order_status_error']);
        $this->render('orders/show', ['title' => 'Commande #' . $id] + $data);
    }

    public function addLine(string $id): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        if (!$this->checkCsrf()) return;
        try {
            $this->service()->addLine((int) $id, $userId, $this->input());
        } catch (NotFoundException $e) {
            $this->abort(404); return;
        } catch (ValidationException | \DomainException $e) {
            $_SESSION['order_status_error'] = $e instanceof ValidationException ? array_values($e->errors())[0] : $e->getMessage();
        }
        $this->app->redirect('/commandes/' . (int) $id);
    }

    public function changeStatus(string $id): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        if (!$this->checkCsrf()) { return; }
        try {
            $this->service()->changeStatus((int) $id, $userId, (string) ($this->input()['status'] ?? ''));
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ValidationException $e) {
            $_SESSION['order_status_error'] = array_values($e->errors())[0];
        }
        $this->app->redirect('/commandes/' . (int) $id);
    }
}
