<?php
declare(strict_types=1);

namespace app\controller;

use app\model\AuditEntry;
use app\repository\AuditRepository;
use app\repository\UserRepository;

/** Journal des actions : lecture seule, réservé à l'administrateur. */
class JournalController extends BaseController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        // Seules les valeurs attendues sont retenues.
        $query = $this->app->request()->query;
        $filters = [];
        if (is_string($query['action']) && isset(AuditEntry::LABELS[$query['action']])) {
            $filters['action'] = $query['action'];
        }
        if (is_string($query['user']) && ctype_digit($query['user']) && (int) $query['user'] > 0) {
            $filters['user'] = (int) $query['user'];
        }
        foreach (['du', 'au'] as $key) {
            if (is_string($query[$key]) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $query[$key], $m)
                && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                $filters[$key] = $query[$key];
            }
        }

        $audit = new AuditRepository($this->db());
        $total = $audit->count($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, is_string($query['page']) ? (int) $query['page'] : 1));

        $this->render('admin/journal', [
            'title' => 'Journal', 'breadcrumbs' => [['Journal', null]],
            'entries' => $audit->search($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'users' => (new UserRepository($this->db()))->labels(),
            'filters' => $filters, 'total' => $total, 'page' => $page, 'pages' => $pages,
        ]);
    }
}
