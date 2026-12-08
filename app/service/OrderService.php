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

    public function getForUser(int $id, int $userId): array
    {
        $order = $this->orders->findForUser($id, $userId);
        if ($order === null) {
            throw new NotFoundException('Commande introuvable.');
        }
        return ['order' => $order, 'lines' => $this->orders->findLines($id)];
    }

    public function create(int $userId, array $input): int
    {
        $rawProduct = trim((string) ($input['product_id'] ?? ''));
        $rawQuantity = trim((string) ($input['quantity'] ?? ''));
        $errors = [];
        if (!preg_match('/^[1-9][0-9]*$/', $rawProduct)) {
            $errors['product_id'] = 'Choisissez un produit.';
        }
        if (!preg_match('/^[1-9][0-9]{0,5}$/', $rawQuantity)) {
            $errors['quantity'] = 'La quantité doit être un entier supérieur à zéro.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $this->orders->createForProduct($userId, (int) $rawProduct, (int) $rawQuantity);
    }
}
