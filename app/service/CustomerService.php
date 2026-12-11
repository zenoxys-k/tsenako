<?php
declare(strict_types=1);

namespace app\service;

use app\model\AuditEntry;
use app\model\Customer;
use app\model\User;
use app\repository\AuditRepository;
use app\repository\CustomerRepository;
use app\utils\ForbiddenException;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/**
 * Règles métier des clients. Un utilisateur gère les clients qu'il a créés ;
 * un administrateur gère ceux de tout le monde.
 */
class CustomerService
{
    public function __construct(private CustomerRepository $customers, private AuditRepository $audit)
    {
    }

    /** @return Customer[] */
    public function search(User $user, string $q = ''): array
    {
        return $this->customers->search($user->isAdmin() ? null : (int) $user->id, mb_substr(trim($q), 0, 100));
    }

    /** Clients que l'utilisateur peut choisir pour une commande. @return Customer[] */
    public function selectable(User $user): array
    {
        return $this->search($user);
    }

    /** Un client que l'utilisateur a le droit de gérer, sinon 404 (inconnu) ou 403 (celui d'un autre). */
    public function getManageable(int $id, User $user): Customer
    {
        $customer = $this->customers->find($id);
        if ($customer === null) {
            throw new NotFoundException('Client introuvable.');
        }
        if (!$user->isAdmin() && $customer->ownerId !== $user->id) {
            throw new ForbiddenException('Ce client appartient à un autre utilisateur : vous ne pouvez ni le modifier ni le supprimer.');
        }
        return $customer;
    }

    public function create(array $input, User $user): int
    {
        [$name, $email, $phone] = $this->validate($input, null);
        $id = $this->customers->create($name, $email, $phone, (int) $user->id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_CREATE, AuditEntry::ENTITY_CUSTOMER, $id, $name));
        return $id;
    }

    public function update(int $id, array $input, User $user): void
    {
        $this->getManageable($id, $user);
        [$name, $email, $phone] = $this->validate($input, $id);
        $this->customers->update($id, $name, $email, $phone);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_UPDATE, AuditEntry::ENTITY_CUSTOMER, $id, $name));
    }

    /**
     * Suppression définitive d'une fiche client, refusée tant qu'il a des commandes
     * (les commandes ne sont jamais supprimées : on ne laisse pas de commande orpheline).
     */
    public function delete(int $id, User $user): void
    {
        $customer = $this->getManageable($id, $user);
        if (!$customer->isDeletable()) {
            throw new ValidationException(['form' => 'Ce client a ' . $customer->orderCount . ' commande(s) : il ne peut pas être supprimé. Les commandes sont conservées pour l’historique et la comptabilité.']);
        }
        $this->customers->delete($id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_PURGE, AuditEntry::ENTITY_CUSTOMER, $id, $customer->name));
    }

    /** @return array{0:string,1:?string,2:?string} nom, e-mail et téléphone nettoyés */
    private function validate(array $input, ?int $exceptId): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $errors = [];

        $length = mb_strlen($name);
        if ($length < Customer::NAME_MIN || $length > Customer::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . Customer::NAME_MIN . ' et ' . Customer::NAME_MAX . ' caractères.';
        }

        if ($email !== '') {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > Customer::EMAIL_MAX) {
                $errors['email'] = 'Adresse e-mail invalide (exemple : nom@exemple.com).';
            } elseif ($this->customers->emailExists($email, $exceptId)) {
                $errors['email'] = 'Un client existe déjà avec cette adresse e-mail.';
            }
        }

        if ($phone !== '' && (strlen($phone) > Customer::PHONE_MAX || preg_match('/^\+?[0-9][0-9 .()-]{4,}$/', $phone) !== 1)) {
            $errors['phone'] = 'Téléphone invalide : chiffres, espaces, points ou tirets (exemple : 034 12 345 67).';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }
        return [$name, $email !== '' ? $email : null, $phone !== '' ? $phone : null];
    }
}
