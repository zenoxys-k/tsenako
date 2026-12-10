<?php
declare(strict_types=1);

namespace app\service;

use app\model\AuditEntry;
use app\model\Product;
use app\model\ProductFilter;
use app\model\User;
use app\repository\AuditRepository;
use app\repository\CategoryRepository;
use app\repository\ProductRepository;
use app\repository\StockMovementRepository;
use app\model\StockMovement;
use app\utils\ForbiddenException;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/**
 * Règles métier des produits : lecture paginée, validation, création, modification,
 * suppression (corbeille), restauration et purge, avec contrôle des droits par rôle.
 *
 *  - utilisateur : crée, modifie, supprime et restaure SES produits ; voit SA corbeille ;
 *  - administrateur : idem pour TOUS les produits, voit la corbeille de tous et purge définitivement.
 */
class ProductService
{
    public const PER_PAGE = 10;

    private ProductRepository $products;
    private CategoryRepository $categories;
    private AuditRepository $audit;
    private ?StockMovementRepository $movements;

    public function __construct(ProductRepository $products, CategoryRepository $categories, AuditRepository $audit, ?StockMovementRepository $movements = null)
    {
        $this->products = $products;
        $this->categories = $categories;
        $this->audit = $audit;
        $this->movements = $movements;
    }

    /** Mouvements de stock d'un produit (ventes, achats, corrections), du plus récent au plus ancien. @return StockMovement[] */
    public function movements(int $id): array
    {
        return $this->movements !== null ? $this->movements->forProduct($id) : [];
    }

    /**
     * Liste : recherche, filtres, tri et pagination sur l'ensemble des produits actifs.
     * Une page hors limites est ramenée dans [1, dernière page].
     */
    public function search(ProductFilter $filter, User $user): array
    {
        if ($filter->mine) {
            $filter->ownerId = (int) $user->id;
        }
        $total = $this->products->countFiltered($filter);
        $filter->page = min($filter->page, $filter->totalPages($total));

        return [
            'items'      => $this->products->findFiltered($filter),
            'total'      => $total,
            'page'       => $filter->page,
            'pages'      => $filter->totalPages($total),
            'filter'     => $filter,
            'categories' => $this->categories->all(),
        ];
    }

    /** Historique d'un produit (création, modifications, suppression, restauration). @return \app\model\AuditEntry[] */
    public function history(int $id): array
    {
        return $this->audit->forEntity(AuditEntry::ENTITY_PRODUCT, $id);
    }

    /** Un produit actif, sinon NotFoundException (page 404). */
    public function get(int $id): Product
    {
        $product = $this->products->findActive($id);
        if ($product === null) {
            throw new NotFoundException('Produit introuvable.');
        }
        return $product;
    }

    /** Un produit actif que cet utilisateur a le droit de modifier (propriétaire ou admin), sinon 404 / 403. */
    public function getEditable(int $id, User $user): Product
    {
        $product = $this->get($id);
        if (!$product->isEditableBy($user)) {
            throw new ForbiddenException('Ce produit appartient à un autre utilisateur.');
        }
        return $product;
    }

    public function categories(): array
    {
        return $this->categories->all();
    }

    public function create(array $input, User $user): int
    {
        $this->validate($input, null);
        $product = Product::fromInput($input);
        $id = $this->products->create($product, (int) $user->id);
        if ($this->movements !== null && $product->stock > 0) {
            $this->movements->add($id, StockMovement::INITIAL, $product->stock, $product->stock, null, (int) $user->id);
        }
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_CREATE, AuditEntry::ENTITY_PRODUCT, $id));
        return $id;
    }

    public function update(int $id, array $input, User $user): void
    {
        $current = $this->getEditable($id, $user);   // 404 si absent, 403 si ce n'est pas le sien (sauf admin)
        $this->validate($input, $id);
        $product = Product::fromInput($input);
        // Le formulaire a été ouvert avec un certain stock (stock_seen). S'il n'a pas été touché, on garde le stock
        // actuel de la base : une vente enregistrée entre-temps ne doit pas être écrasée par un vieux formulaire.
        if ((string) ($input['stock_seen'] ?? '') === trim((string) ($input['stock'] ?? ''))) {
            $product->stock = $current->stock;
        }
        $this->products->update($id, $product);
        if ($this->movements !== null && $product->stock !== $current->stock) {
            $this->movements->add($id, StockMovement::ADJUSTMENT, $product->stock - $current->stock, $product->stock, null, (int) $user->id);
        }
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_UPDATE, AuditEntry::ENTITY_PRODUCT, $id));
    }

    /** Suppression logique : le produit part dans la corbeille de son propriétaire. */
    public function delete(int $id, User $user): void
    {
        $product = $this->getEditable($id, $user);
        $this->products->softDelete($id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_DELETE, AuditEntry::ENTITY_PRODUCT, $id, $product->name));
    }

    /** Page de la corbeille : celle de l'utilisateur, ou celle de tous pour un admin. */
    public function trash(User $user, int $page): array
    {
        $ownerId = $user->isAdmin() ? null : (int) $user->id;
        $total = $this->products->countTrash($ownerId);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        return [
            'items' => $this->products->findTrashPage($ownerId, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    /** Un produit de la corbeille (404 s'il n'existe pas ou n'est pas supprimé). */
    public function getTrashed(int $id): Product
    {
        $product = $this->products->findAny($id);
        if ($product === null || !$product->isDeleted()) {
            throw new NotFoundException('Produit introuvable dans la corbeille.');
        }
        return $product;
    }

    /** Remet un produit supprimé dans le catalogue (propriétaire ou admin). */
    public function restore(int $id, User $user): void
    {
        $product = $this->getTrashed($id);
        if (!$product->isEditableBy($user)) {
            throw new ForbiddenException('Ce produit appartient à un autre utilisateur.');
        }
        $this->products->restore($id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_RESTORE, AuditEntry::ENTITY_PRODUCT, $id, $product->name));
    }

    /** Suppression définitive, réservée aux administrateurs. */
    public function purge(int $id, User $user): void
    {
        if (!$user->isAdmin()) {
            throw new ForbiddenException('Seul un administrateur peut supprimer définitivement.');
        }
        $product = $this->getTrashed($id);
        if ($this->products->isOrdered($id)) {
            throw new ValidationException(['form' => 'Ce produit figure dans une commande : il reste dans la corbeille.']);
        }
        $this->products->purge($id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_PURGE, AuditEntry::ENTITY_PRODUCT, $id, $product->name . ' (' . $product->sku . ')'));
    }

    /** Valide les données du formulaire (valeurs brutes). Lance ValidationException avec les erreurs par champ. */
    private function validate(array $input, ?int $exceptId): void
    {
        $name = trim((string) ($input['name'] ?? ''));
        $sku = Product::normalizeSku((string) ($input['sku'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));

        $errors = [];

        $len = mb_strlen($name);
        if ($len < Product::NAME_MIN || $len > Product::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . Product::NAME_MIN . ' et ' . Product::NAME_MAX . ' caractères.';
        }

        $len = strlen($sku);
        if ($len < Product::SKU_MIN || $len > Product::SKU_MAX || !preg_match(Product::SKU_PATTERN, $sku)) {
            $errors['sku'] = 'Le SKU doit contenir de ' . Product::SKU_MIN . ' à ' . Product::SKU_MAX . ' caractères : lettres majuscules, chiffres, - ou _.';
        } elseif ($this->products->skuExists($sku, $exceptId)) {
            $errors['sku'] = 'Ce SKU est déjà utilisé.';
        }

        if (mb_strlen($description) > Product::DESCRIPTION_MAX) {
            $errors['description'] = 'La description est limitée à ' . Product::DESCRIPTION_MAX . ' caractères.';
        }

        // Prix, stock et seuil : entiers >= 0 (on vérifie le texte brut, car (int) "abc" vaudrait 0).
        $numbers = [
            'price'     => ['Le prix', Product::PRICE_MAX],
            'stock'     => ['Le stock', Product::STOCK_MAX],
            'min_stock' => ["Le seuil d'alerte", Product::STOCK_MAX],
        ];
        foreach ($numbers as $field => [$label, $max]) {
            $raw = trim((string) ($input[$field] ?? ''));
            if (!preg_match('/^[0-9]{1,12}$/', $raw) || (int) $raw > $max) {
                $errors[$field] = $label . ' doit être un entier compris entre 0 et ' . number_format($max, 0, ',', ' ') . '.';
            }
        }

        $categoryId = (int) ($input['category_id'] ?? 0);
        if ($categoryId <= 0 || !$this->categories->exists($categoryId)) {
            $errors['category_id'] = 'Choisissez une catégorie.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
