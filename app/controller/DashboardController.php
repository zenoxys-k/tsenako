<?php
declare(strict_types=1);

namespace app\controller;

use app\model\Order;
use app\repository\OrderRepository;
use app\repository\ProductRepository;

/** Tableau de bord : l'administrateur voit tout, un utilisateur ses commandes (comme la liste). */
class DashboardController extends BaseController
{
    private const PERIODS = [7, 30, 90];

    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) return;

        $days = (int) ($this->app->request()->query['periode'] ?? 7);
        if (!in_array($days, self::PERIODS, true)) $days = 7;
        $today = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $orders = new OrderRepository($this->db());
        $userId = $user->isAdmin() ? null : (int) $user->id;
        $todayFilter = ['du' => $today, 'au' => $today];
        $salesFilter = ['du' => $from, 'au' => $today, 'statut' => 'ca'];
        $pendingFilter = ['statut' => 'validated'];

        // Alertes : chiffres comptés par la base (COUNT), avec les mêmes conditions que les listes liées.
        $lateFilter = ['statut' => 'validated', 'retard' => '1'];
        $stockQuery = ['stock' => 'alert'] + ($userId !== null ? ['mine' => '1'] : []);

        $byDay = $orders->daily($userId, $salesFilter);
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $series[$day] = (int) ($byDay[$day]['total'] ?? 0);
        }

        $this->render('dashboard', [
            'title' => t('dashboard.title'),
            'days' => $days,
            'periods' => self::PERIODS,
            'from' => $from,
            'today' => $today,
            'todayCount' => count($orders->search($userId, $todayFilter)),
            'revenue' => array_sum($series),
            'pendingCount' => count($orders->search($userId, $pendingFilter)),
            'series' => $series,
            'todayUrl' => query_url('/commandes', $todayFilter),
            'salesUrl' => query_url('/commandes', $salesFilter),
            'pendingUrl' => query_url('/commandes', $pendingFilter),
            'lowStockCount' => (new ProductRepository($this->db()))->countAlerts($userId),
            'lowStockUrl' => query_url('/produits', $stockQuery),
            'lateCount' => $orders->count($userId, $lateFilter),
            'lateUrl' => query_url('/commandes', $lateFilter),
            'lateDays' => Order::LATE_AFTER_DAYS,
        ]);
    }
}
