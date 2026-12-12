<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\OrderRepository;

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

        $byDay = $orders->daily($userId, $salesFilter);
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $series[$day] = (int) ($byDay[$day]['total'] ?? 0);
        }

        $this->render('dashboard', [
            'title' => t('Tableau de bord', 'Dashboard'),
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
        ]);
    }
}
