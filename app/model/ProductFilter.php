<?php
declare(strict_types=1);

namespace app\model;

/**
 * Paramètres de liste des produits : recherche, filtres, tri, pagination.
 * N'est pas une table : sert de contrat entre contrôleur, service et repository.
 */
class ProductFilter
{
    public const SCOPE_ACTIVE = 'active';
    public const SCOPE_TRASH = 'trash';

    /** Clé de tri (URL) => colonne SQL. Liste blanche : jamais de colonne issue de l'URL. */
    public const SORTABLE = [
        'name' => 'p.name',
        'sku' => 'p.sku',
        'price' => 'p.price',
        'stock' => 'p.stock',
        'category' => 'c.name',
        'created_at' => 'p.created_at',
        'updated_at' => 'p.updated_at',
        'deleted_at' => 'p.deleted_at',
    ];

    /** Filtre « en alerte » : rupture ou stock faible. */
    public const STOCK_ALERT = 'alert';
    public const SEARCH_MAX = 100;

    public const PER_PAGE_OPTIONS = [10, 20, 50];
    public const DEFAULT_PER_PAGE = 10;

    public string $search = '';
    public ?int $categoryId = null;
    public ?string $stockStatus = null;   // Product::STOCK_* ou null (tous)
    public ?int $ownerId = null;          // null = tous les propriétaires
    public bool $mine = false;            // « mes produits » (le service renseigne ownerId)
    public string $scope = self::SCOPE_ACTIVE;
    public string $sort = 'created_at';
    public string $direction = 'desc';
    public int $page = 1;
    public int $perPage = self::DEFAULT_PER_PAGE;

    /** Construit un filtre sûr à partir de $_GET (toute valeur invalide revient au défaut). */
    public static function fromQuery(array $query): self
    {
        $query = array_filter($query, 'is_scalar');   // ?q[]=x est ignoré
        $f = new self();
        $f->search = mb_substr(trim((string) ($query['q'] ?? '')), 0, self::SEARCH_MAX);

        $category = (int) ($query['category'] ?? 0);
        $f->categoryId = $category > 0 ? $category : null;

        $stock = (string) ($query['stock'] ?? '');
        $f->stockStatus = in_array($stock, array_merge(Product::STOCK_STATUSES, [self::STOCK_ALERT]), true) ? $stock : null;
        $f->mine = (string) ($query['mine'] ?? '') === '1';

        $sort = (string) ($query['sort'] ?? '');
        if (isset(self::SORTABLE[$sort])) {
            $f->sort = $sort;
        }
        $f->direction = strtolower((string) ($query['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $f->page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['per_page'] ?? self::DEFAULT_PER_PAGE);
        $f->perPage = in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;

        return $f;
    }

    /** Y a-t-il un filtre ou une recherche actifs (hors tri et pagination) ? */
    public function isFiltered(): bool
    {
        return $this->search !== '' || $this->categoryId !== null || $this->stockStatus !== null || $this->mine;
    }

    public function isTrash(): bool
    {
        return $this->scope === self::SCOPE_TRASH;
    }

    public function sortColumn(): string
    {
        return self::SORTABLE[$this->sort] ?? self::SORTABLE['created_at'];
    }

    public function sortDirection(): string
    {
        return $this->direction === 'asc' ? 'ASC' : 'DESC';
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function totalPages(int $total): int
    {
        return max(1, (int) ceil($total / $this->perPage));
    }

    /** Paramètres d'URL à conserver dans les liens de pagination et de tri. */
    public function toQuery(array $override = []): array
    {
        $query = array_filter([
            'q' => $this->search,
            'category' => $this->categoryId,
            'stock' => $this->stockStatus,
            'mine' => $this->mine ? 1 : null,
            'sort' => $this->sort,
            'dir' => $this->direction,
            'per_page' => $this->perPage,
            'page' => $this->page,
        ], static function ($v) {
            return $v !== null && $v !== '';
        });
        return array_merge($query, $override);
    }
}