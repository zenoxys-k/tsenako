<?php

declare(strict_types=1);

namespace app\service;

use app\model\Order;
use app\repository\OrderRepository;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/** Règles métier des commandes du client connecté. */
class OrderService
{
    private OrderRepository $orders;

    public function __construct(OrderRepository $orders)
    {
        $this->orders = $orders;
    }

    public function allForUser(int $userId): array
    {
        return $this->orders->findAllForUser($userId);
    }

    public function all(): array { return $this->orders->findAll(); }
    /** Crée un brouillon pour un client que l'utilisateur a le droit d'utiliser. */
    public function createDraft(int $userId, array $input, array $selectable): int
    {
        $customerId = filter_var($input['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $allowed = array_map(static fn ($c) => $c->id, $selectable);
        if (!$customerId || !in_array($customerId, $allowed, true)) {
            throw new ValidationException(['customer_id' => 'Choisissez un client dans la liste.']);
        }
        return $this->orders->createDraft($userId, $customerId);
    }
    public function cancelAsManager(int $id, int $managerId): bool { return $this->orders->cancelAsManager($id, $managerId); }

    public function getForUser(int $id, int $userId, bool $isAdmin = false): array
    {
        $order = $isAdmin ? $this->orders->find($id) : $this->orders->findForUser($id, $userId);
        if ($order === null) {
            throw new NotFoundException('Commande introuvable.');
        }
        return ['order' => $order, 'lines' => $this->orders->findLines($id)];
    }

    public function addLine(int $id, int $userId, array $input): void
    {
        $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        if (!$productId || !$quantity) throw new ValidationException(['line' => 'Sélectionnez un produit et une quantité valide.']);
        $this->orders->addLine($id, $userId, $productId, $quantity);
    }

    public function changeStatus(int $id, int $userId, string $nextStatus): void
    {
        if (!in_array($nextStatus, [Order::STATUS_VALIDATED, Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            throw new ValidationException(['status' => 'Statut demandé invalide.']);
        }
        $order = $this->orders->findForUser($id, $userId);
        if ($order === null) throw new NotFoundException('Commande introuvable.');
        $allowed = [
            Order::STATUS_DRAFT => [Order::STATUS_VALIDATED, Order::STATUS_CANCELLED],
            Order::STATUS_VALIDATED => [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED],
            Order::STATUS_DELIVERED => [],
            Order::STATUS_CANCELLED => [],
        ];
        if (!in_array($nextStatus, $allowed[$order->status] ?? [], true)) {
            throw new ValidationException(['status' => 'Cette transition de statut n’est pas autorisée.']);
        }
        if ($nextStatus === Order::STATUS_VALIDATED && !$this->orders->findLines($id)) {
            throw new ValidationException(['status' => 'Ajoutez au moins une ligne avant de valider.']);
        }
        if (!$this->orders->updateStatus($id, $userId, $order->status, $nextStatus)) {
            throw new ValidationException(['status' => 'La commande vient de changer. Rechargez la page.']);
        }
    }

    public function create(int $userId, array $input): int
    {
        $errors = [];
        $rawLines = $input['lines'] ?? null;
        $lines = [];
        if (!is_array($rawLines) || !$rawLines || count($rawLines) > 100) {
            throw new ValidationException(['lines' => 'Ajoutez au moins un produit à la commande.']);
        }
        foreach ($rawLines as $index => $line) {
            if (!is_array($line)) {
                $errors['lines'] = 'Les lignes de commande sont invalides.';
                break;
            }
            $product = is_scalar($line['product_id'] ?? '') ? trim((string) ($line['product_id'] ?? '')) : '';
            $quantity = is_scalar($line['quantity'] ?? '') ? trim((string) ($line['quantity'] ?? '')) : 'x';
            if ($quantity === '' || $quantity === '0') {
                continue;
            }
            if (!preg_match('/^[1-9][0-9]{0,8}$/', $product)) {
                $errors['lines'] = 'Choisissez un produit pour chaque ligne.';
            } elseif (!preg_match('/^[1-9][0-9]{0,5}$/', $quantity)) {
                $errors['qty_' . $product] = 'Saisissez un entier entre 1 et 999 999.';
            } else {
                $productId = (int) $product;
                $lines[$productId] = ($lines[$productId] ?? 0) + (int) $quantity;
            }
        }
        if (!$lines && !$errors) {
            $errors['lines'] = 'Saisissez une quantité pour au moins un produit.';
        }
        if ($errors || !$lines) {
            throw new ValidationException($errors);
        }
        foreach ($lines as $quantity) {
            if ($quantity > 1000000) throw new ValidationException(['lines' => 'La quantité totale dépasse la limite autorisée.']);
        }
        return $this->orders->createForLines($userId, $lines);
    }
}
