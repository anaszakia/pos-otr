<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\JastipSession;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        JastipSession::syncExpiredStatuses();

        $paidStatuses = Order::paidStatusValues();

        $sessionStats = JastipSession::query()
            ->withCount([
                'orders as paid_orders_count' => fn ($query) => $query->whereIn('status', $paidStatuses),
                'orders as pending_orders_count' => fn ($query) => $query->where('status', OrderStatus::PendingVerification->value),
            ])
            ->withSum(
                ['orders as revenue' => fn ($query) => $query->whereIn('status', $paidStatuses)],
                'total_amount',
            )
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('scheduled_at')
            ->limit(5)
            ->get(['id', 'name', 'status', 'scheduled_at', 'order_start_at', 'order_deadline_at']);

        return Inertia::render('Dashboard', [
            'summary' => [
                'totalRevenue' => Order::totalPaidRevenue(),
                'paidOrdersCount' => Order::countPaid(),
                'pendingVerificationCount' => Order::countPendingVerification(),
                'openSessionsCount' => JastipSession::countOpenActive(),
            ],
            'topMenus' => OrderItem::topSelling(5),
            'sessionStats' => $sessionStats,
            'recentOrders' => Order::recentForDashboard(5),
        ]);
    }
}
