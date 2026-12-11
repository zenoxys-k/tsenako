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

    /** Adresse de la liste avec les derniers filtres de l'utilisateur. */
    private function listUrl(): string
    {
        return query_url('/commandes', (array) ($_SESSION['orders_list'] ?? []));
    }

    public function index(): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        $admin = $this->currentUser()->isAdmin();
        $filters = [];
        $query = $this->app->request()->query;
        foreach (['du', 'au'] as $key) {
            if (is_string($query[$key]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $query[$key])) $filters[$key] = $query[$key];
        }
        if (in_array($query['statut'], [...\app\model\Order::STATUSES, 'ca'], true)) $filters['statut'] = $query['statut'];
        // Tri : seules les colonnes connues sont acceptées ; sinon le défaut (plus récentes d'abord).
        $sort = [
            'tri'  => is_string($query['tri']) && isset(OrderRepository::SORTS[$query['tri']]) ? $query['tri'] : 'id',
            'sens' => $query['sens'] === 'asc' ? 'asc' : 'desc',
        ];
        // Filtres et tri sont gardés : « Retour aux commandes » les retrouve.
        $_SESSION['orders_list'] = $filters + ($sort !== ['tri' => 'id', 'sens' => 'desc'] ? $sort : []);
        $this->render('orders/index', [
            'breadcrumbs' => [[$admin ? 'Toutes les commandes' : 'Mes commandes', null]],
            'title' => $admin ? 'Toutes les commandes' : 'Mes commandes',
            'orders' => (new OrderRepository($this->db()))->search($admin ? null : $userId, $filters, $sort),
            'isAdmin' => $admin, 'filters' => $filters, 'sort' => $sort,
        ]);
    }

    private function customerService(): \app\service\CustomerService
    {
        return new \app\service\CustomerService(new \app\repository\CustomerRepository($this->db()), new \app\repository\AuditRepository($this->db()));
    }

    private function renderCreateForm(array $errors = [], array $old = []): void
    {
        $this->render('orders/form', [
            'title' => 'Nouvelle commande', 'listUrl' => $this->listUrl(), 'errors' => $errors, 'old' => $old,
            'customers' => $this->customerService()->selectable($this->currentUser()),
            'breadcrumbs' => [['Commandes', $this->listUrl()], ['Nouvelle commande', null]],
        ], $errors ? 422 : 200);
    }

    public function createForm(): void
    {
        if ($this->userId() === null) { $this->app->redirect('/login'); return; }
        $this->renderCreateForm();
    }

    public function create(): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        if (!$this->checkCsrf()) { return; }
        $input = $this->input();
        try {
            $id = $this->service()->createDraft($userId, $input, $this->customerService()->selectable($this->currentUser()));
        } catch (ValidationException $e) {
            $this->renderCreateForm($e->errors(), $input);
            return;
        }
        \app\utils\Session::flash('success', 'Brouillon créé. Ajoutez maintenant un produit.');
        $this->app->redirect('/commandes/' . $id);
    }

    public function managerCancel(string $id): void
    {
        $manager = $this->requireAdmin('Action réservée aux administrateurs : votre compte est un compte utilisateur. Vous pouvez annuler vos propres commandes depuis leur détail.');
        if ($manager === null || !$this->checkCsrf()) return;
        if ($this->service()->cancelAsManager((int) $id, (int) $manager->id)) {
            \app\utils\Session::flash('success', 'Commande annulée, stock remis à jour.');
        } else {
            \app\utils\Session::flash('error', 'Cette commande ne peut plus être annulée.');
        }
        $this->app->redirect($this->listUrl());
    }

    public function show(string $id): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        try {
        $data = $this->service()->getForUser((int) $id, $userId, $this->currentUser()->isAdmin());
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        }
        $data += (new OrderRepository($this->db()))->findWithCustomer((int) $id) ?? [];
        $data['products'] = (new ProductRepository($this->db()))->findAvailable();
        $data['isOwner'] = $data['order']->userId === $userId;
        $data['old'] = $_SESSION['line_old'] ?? [];
        unset($_SESSION['line_old']);
        $data['listUrl'] = $this->listUrl();
        $data['breadcrumbs'] = [['Commandes', $this->listUrl()], ['Commande #' . (int) $id, null]];
        $this->render('orders/show', ['title' => 'Commande #' . (int) $id] + $data);
    }

    public function addLine(string $id): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        if (!$this->checkCsrf()) return;
        try {
            $this->service()->addLine((int) $id, $userId, $this->input());
            \app\utils\Session::flash('success', 'Ligne ajoutée à la commande.');
        } catch (NotFoundException $e) {
            $this->abort(404); return;
        } catch (ValidationException | \DomainException $e) {
            $_SESSION['line_old'] = $this->input();
            \app\utils\Session::flash('error', $e instanceof ValidationException ? array_values($e->errors())[0] : $e->getMessage());
        }
        $this->app->redirect('/commandes/' . (int) $id);
    }

    public function changeStatus(string $id): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        if (!$this->checkCsrf()) { return; }
        try {
            $status = (string) ($this->input()['status'] ?? '');
            $this->service()->changeStatus((int) $id, $userId, $status);
            \app\utils\Session::flash('success', [
                'validated' => 'Commande validée.',
                'delivered' => 'Commande marquée comme livrée.',
                'cancelled' => 'Commande annulée, stock remis à jour.',
            ][$status]);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ValidationException $e) {
            \app\utils\Session::flash('error', array_values($e->errors())[0]);
        }
        $this->app->redirect('/commandes/' . (int) $id);
    }
}
