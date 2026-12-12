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
        // Filtre « en retard » : lien des alertes du tableau de bord.
        if ($query['retard'] === '1') $filters['retard'] = '1';
        // Tri : seules les colonnes connues sont acceptées ; sinon le défaut (plus récentes d'abord).
        $sort = [
            'tri'  => is_string($query['tri']) && isset(OrderRepository::SORTS[$query['tri']]) ? $query['tri'] : 'id',
            'sens' => $query['sens'] === 'asc' ? 'asc' : 'desc',
        ];
        // Filtres et tri sont gardés : « Retour aux commandes » les retrouve.
        $_SESSION['orders_list'] = $filters + ($sort !== ['tri' => 'id', 'sens' => 'desc'] ? $sort : []);
        $this->render('orders/index', [
            'breadcrumbs' => [[$admin ? t('orders.title.all') : t('orders.title.mine'), null]],
            'title' => $admin ? t('orders.title.all') : t('orders.title.mine'),
            'orders' => (new OrderRepository($this->db()))->search($admin ? null : $userId, $filters, $sort),
            'isAdmin' => $admin, 'filters' => $filters, 'sort' => $sort,
        ]);
    }

    public function createForm(): void
    {
        if ($this->userId() === null) { $this->app->redirect('/login'); return; }
        $this->render('orders/form', ['title' => 'Nouvelle commande', 'listUrl' => $this->listUrl(), 'breadcrumbs' => [['Commandes', $this->listUrl()], ['Nouvelle commande', null]]]);
    }

    public function create(): void
    {
        $userId = $this->userId();
        if ($userId === null) { $this->app->redirect('/login'); return; }
        if (!$this->checkCsrf() || !$this->checkVerified()) { return; }
        $id = $this->service()->createDraft($userId);
        \app\utils\Session::flash('success', 'Brouillon créé. Ajoutez maintenant un produit.');
        $this->app->redirect('/commandes/' . $id);
    }

    public function managerCancel(string $id): void
    {
        $manager = $this->requireAdmin('Action réservée aux gestionnaires (administrateurs) : votre compte est un compte utilisateur. Vous pouvez annuler vos propres commandes depuis leur détail.');
        if ($manager === null || !$this->checkCsrf() || !$this->checkVerified()) return;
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
        $data['history'] = (new OrderRepository($this->db()))->statusHistory((int) $id);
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
        if (!$this->checkCsrf() || !$this->checkVerified()) return;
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
        if (!$this->checkCsrf() || !$this->checkVerified()) { return; }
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
