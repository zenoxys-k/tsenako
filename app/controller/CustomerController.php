<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\AuditRepository;
use app\repository\CustomerRepository;
use app\service\CustomerService;
use app\utils\ForbiddenException;
use app\utils\NotFoundException;
use app\utils\Session;
use app\utils\ValidationException;

/** Clients : liste, création, modification, suppression (avec confirmation). */
class CustomerController extends BaseController
{
    private function service(): CustomerService
    {
        return new CustomerService(new CustomerRepository($this->db()), new AuditRepository($this->db()));
    }

    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        $q = $this->app->request()->query['q'] ?? '';
        $q = is_string($q) ? trim($q) : '';
        $this->render('customers/index', [
            'title' => 'Clients', 'customers' => $this->service()->search($user, $q), 'q' => $q, 'isAdmin' => $user->isAdmin(),
            'breadcrumbs' => [['Clients', null]],
        ]);
    }

    public function createForm(): void
    {
        if ($this->requireUser() === null) {
            return;
        }
        $this->renderForm('Nouveau client', '/clients', null, [], []);
    }

    public function create(): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $this->service()->create($input, $user);
        } catch (ValidationException $e) {
            // Le formulaire revient avec les erreurs, champ par champ, et la saisie conservée.
            $this->renderForm('Nouveau client', '/clients', null, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Client créé.');
        $this->app->redirect('/clients');
    }

    public function editForm(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        try {
            $customer = $this->service()->getManageable((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        $this->renderForm('Modifier le client', '/clients/' . $customer->id . '/modifier', $customer->id, [], [
            'name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone,
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf()) {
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
            $this->renderForm('Modifier le client', '/clients/' . (int) $id . '/modifier', (int) $id, $e->errors(), $input);
            return;
        }
        Session::flash('success', 'Client modifié.');
        $this->app->redirect('/clients');
    }

    public function deleteConfirm(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        try {
            $customer = $this->service()->getManageable((int) $id, $user);
        } catch (NotFoundException $e) {
            $this->abort(404);
            return;
        } catch (ForbiddenException $e) {
            $this->forbidden($e->getMessage());
            return;
        }
        $this->render('customers/delete', ['title' => 'Supprimer le client', 'customer' => $customer, 'errors' => [], 'breadcrumbs' => [['Clients', '/clients'], ['Supprimer', null]]]);
    }

    public function delete(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf()) {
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
        } catch (ValidationException $e) {
            // Client encore utilisé par des commandes : on réaffiche la confirmation avec la raison.
            $this->render('customers/delete', [
                'title' => 'Supprimer le client', 'customer' => $this->service()->getManageable((int) $id, $user), 'errors' => $e->errors(),
                'breadcrumbs' => [['Clients', '/clients'], ['Supprimer', null]],
            ], 422);
            return;
        }
        Session::flash('success', 'Client supprimé.');
        $this->app->redirect('/clients');
    }

    private function renderForm(string $title, string $action, ?int $customerId, array $errors, array $old): void
    {
        $this->render('customers/form', [
            'title' => $title, 'action' => $action, 'errors' => $errors, 'old' => $old,
            'breadcrumbs' => [['Clients', '/clients'], [$customerId ? 'Modifier' : 'Nouveau client', null]],
        ], $errors ? 422 : 200);
    }
}
