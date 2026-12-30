<?php

namespace App\Http\Controllers;

use App\Enums\JastipSessionStatus;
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

        $paidStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::ReadyForPickup->value,
            OrderStatus::Completed->value,
        ];

        $totalRevenue = (int) Order::query()
            ->whereIn('status', $paidStatuses)
            ->sum('total_amount');

        $paidOrdersCount = Order::query()
            ->whereIn('status', $paidStatuses)
            ->count();

        $pendingVerificationCount = Order::query()
            ->where('status', OrderStatus::PendingVerification->value)
            ->count();

        $openSessionsCount = JastipSession::query()
            ->where('status', JastipSessionStatus::Open)
            ->where('order_deadline_at', '>', now())
            ->count();

        $topMenus = OrderItem::query()
            ->selectRaw('order_items.item_name, SUM(order_items.quantity) as total_qty, SUM(order_items.subtotal) as total_revenue')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', $paidStatuses)
            ->whereNull('orders.deleted_at')
            ->groupBy('order_items.item_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'name' => $row->item_name,
                'total_qty' => (int) $row->total_qty,
                'total_revenue' => (int) $row->total_revenue,
            ]);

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

        $recentOrders = Order::query()
            ->with('session:id,name')
            ->latest('ordered_at')
            ->limit(5)
            ->get(['id', 'order_number', 'source', 'jastip_session_id', 'customer_name', 'total_amount', 'status', 'ordered_at']);

        return Inertia::render('Dashboard', [
            'summary' => [
                'totalRevenue' => $totalRevenue,
                'paidOrdersCount' => $paidOrdersCount,
                'pendingVerificationCount' => $pendingVerificationCount,
                'openSessionsCount' => $openSessionsCount,
            ],
            'topMenus' => $topMenus,
            'sessionStats' => $sessionStats,
            'recentOrders' => $recentOrders,
        ]);
    }
}
