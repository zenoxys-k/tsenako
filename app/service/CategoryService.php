<?php
declare(strict_types=1);

namespace app\service;

use app\model\AuditEntry;
use app\model\Category;
use app\model\User;
use app\repository\AuditRepository;
use app\repository\CategoryRepository;
use app\utils\ForbiddenException;
use app\utils\NotFoundException;
use app\utils\ValidationException;

/** Règles métier des catégories (gestion réservée aux administrateurs, vérifiée par le contrôleur). */
class CategoryService
{
    private CategoryRepository $categories;
    private AuditRepository $audit;

    public function __construct(CategoryRepository $categories, AuditRepository $audit)
    {
        $this->categories = $categories;
        $this->audit = $audit;
    }

    /** @return Category[] */
    public function all(): array
    {
        return $this->categories->allWithCount();
    }

    public function get(int $id): Category
    {
        $category = $this->categories->find($id);
        if ($category === null) {
            throw new NotFoundException('Catégorie introuvable.');
        }
        return $category;
    }

    public function create(array $input, User $user): int
    {
        [$name, $description] = $this->validate($input, null);
        $id = $this->categories->create($name, $description);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_CREATE, AuditEntry::ENTITY_CATEGORY, $id, $name));
        return $id;
    }

    public function update(int $id, array $input, User $user): void
    {
        $this->get($id);
        [$name, $description] = $this->validate($input, $id);
        $this->categories->update($id, $name, $description);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_UPDATE, AuditEntry::ENTITY_CATEGORY, $id, $name));
    }

    /** Suppression logique, refusée tant que des produits (corbeille comprise) utilisent la catégorie. */
    public function delete(int $id, User $user): void
    {
        $category = $this->get($id);
        $this->assertUnused($category);
        $this->categories->softDelete($id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_DELETE, AuditEntry::ENTITY_CATEGORY, $id, $category->name));
    }

    /** @return Category[] */
    public function trashed(): array
    {
        return $this->categories->allTrashed();
    }

    public function restore(int $id, User $user): void
    {
        $category = $this->getTrashed($id, $user);
        $this->categories->restore($id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_RESTORE, AuditEntry::ENTITY_CATEGORY, $id, $category->name));
    }

    /** Suppression définitive : administrateur seulement, et seulement depuis la corbeille. */
    public function purge(int $id, User $user): void
    {
        $category = $this->getTrashed($id, $user);
        $this->assertUnused($category);
        $this->categories->purge($id);
        $this->audit->add(AuditEntry::make($user->id, AuditEntry::ACTION_PURGE, AuditEntry::ENTITY_CATEGORY, $id, $category->name));
    }

    private function getTrashed(int $id, User $user): Category
    {
        if (!$user->isAdmin()) {
            throw new ForbiddenException('Réservé aux administrateurs.');
        }
        $category = $this->categories->find($id, true);
        if ($category === null) {
            throw new NotFoundException('Catégorie introuvable dans la corbeille.');
        }
        return $category;
    }

    private function assertUnused(Category $category): void
    {
        if (!$category->isDeletable()) {
            throw new ValidationException(['form' => 'Cette catégorie contient encore ' . $category->productCount . ' produit(s) (corbeille comprise). Déplacez-les ou purgez-les d\'abord.']);
        }
    }

    /** @return array{0:string,1:?string} nom et description nettoyés */
    private function validate(array $input, ?int $exceptId): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $errors = [];

        $len = mb_strlen($name);
        if ($len < Category::NAME_MIN || $len > Category::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . Category::NAME_MIN . ' et ' . Category::NAME_MAX . ' caractères.';
        } elseif ($this->categories->nameExists($name, $exceptId)) {
            $errors['name'] = $this->categories->nameInTrash($name)
                ? 'Une catégorie de la corbeille porte ce nom : restaurez-la ou supprimez-la définitivement.'
                : 'Une catégorie porte déjà ce nom.';
        }

        if (mb_strlen($description) > Category::DESCRIPTION_MAX) {
            $errors['description'] = 'La description est limitée à ' . Category::DESCRIPTION_MAX . ' caractères.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }
        return [$name, $description !== '' ? $description : null];
    }
}
