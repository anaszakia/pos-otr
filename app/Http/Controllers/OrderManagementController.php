<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\JastipSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\SessionMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderManagementController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->filled('session_id')) {
            $sessions = JastipSession::query()
                ->withCount('orders')
                ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
                ->orderByDesc('scheduled_at')
                ->get(['id', 'name', 'status', 'scheduled_at']);

            return Inertia::render('orders/Sessions', [
                'sessions' => $sessions,
            ]);
        }

        $selectedSession = JastipSession::query()
            ->find($request->integer('session_id'), ['id', 'name', 'status']);

        $orders = Order::query()
            ->with(['session:id,name', 'payments:id,order_id,method,status,amount,proof_path'])
            ->where('jastip_session_id', $request->integer('session_id'))
            ->when($request->filled('source'), fn ($query) => $query->where('source', $request->string('source')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($q) use ($search): void {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%");
                });
            })
            ->latest('ordered_at')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Order $order): array {
                return [
                    ...$order->toArray(),
                    'allowed_next_statuses' => array_map(
                        fn (OrderStatus $status): array => [
                            'value' => $status->value,
                            'label' => $status->label(),
                        ],
                        $order->status->allowedNextStatuses(),
                    ),
                ];
            });

        $sessions = JastipSession::query()
            ->orderByDesc('scheduled_at')
            ->get(['id', 'name']);

        $verifiedStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::ReadyForPickup->value,
            OrderStatus::Completed->value,
        ];

        $menuQuantities = OrderItem::query()
            ->selectRaw('order_items.session_menu_id, SUM(order_items.quantity) as total_qty')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.jastip_session_id', $request->integer('session_id'))
            ->whereIn('orders.status', $verifiedStatuses)
            ->whereNull('orders.deleted_at')
            ->when($request->filled('source'), fn ($query) => $query->where('orders.source', $request->string('source')))
            ->when($request->filled('status'), fn ($query) => $query->where('orders.status', $request->string('status')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($q) use ($search): void {
                    $q->where('orders.order_number', 'like', "%{$search}%")
                        ->orWhere('orders.customer_name', 'like', "%{$search}%");
                });
            })
            ->groupBy('order_items.session_menu_id')
            ->pluck('total_qty', 'session_menu_id');

        $menuStats = SessionMenu::query()
            ->where('jastip_session_id', $request->integer('session_id'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (SessionMenu $menu): array => [
                'id' => $menu->id,
                'name' => $menu->name,
                'total_quantity' => (int) ($menuQuantities->get($menu->id) ?? 0),
            ]);

        $totalReceivedAmount = (int) Order::query()
            ->where('jastip_session_id', $request->integer('session_id'))
            ->whereIn('status', $verifiedStatuses)
            ->when($request->filled('source'), fn ($query) => $query->where('source', $request->string('source')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($q) use ($search): void {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%");
                });
            })
            ->sum('total_amount');

        return Inertia::render('orders/Index', [
            'orders' => $orders,
            'sessions' => $sessions,
            'selectedSession' => $selectedSession,
            'menuStats' => $menuStats,
            'totalReceivedAmount' => $totalReceivedAmount,
            'filters' => $request->only(['source', 'status', 'session_id', 'search']),
        ]);
    }

    public function export(Request $request): HttpResponse
    {
        $sessionId = $request->integer('session_id');
        $session = JastipSession::findOrFail($sessionId);

        $paidStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::ReadyForPickup->value,
            OrderStatus::Completed->value,
        ];

        $orders = Order::query()
            ->where('jastip_session_id', $session->id)
            ->whereIn('status', $paidStatuses)
            ->with('items')
            ->orderBy('ordered_at')
            ->get();

        $menuTotals = [];
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $menuTotals[$item->item_name] = ($menuTotals[$item->item_name] ?? 0) + $item->quantity;
            }
        }
        ksort($menuTotals);

        $filename = 'pesanan-'.Str::slug($session->name).'-'.now()->format('Ymd-His').'.xls';

        $html = view('orders.export', [
            'session' => $session,
            'orders' => $orders,
            'menuTotals' => $menuTotals,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function thermalReceipt(Order $order): View
    {
        $order->load(['session:id,name,scheduled_at', 'items', 'payments']);

        return view('orders.thermal', [
            'order' => $order,
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load([
            'session:id,name,scheduled_at',
            'items',
            'payments.verifier:id,name',
            'statusHistories' => fn ($query) => $query->with('changer:id,name')->latest('changed_at'),
        ]);

        return Inertia::render('orders/Show', [
            'order' => $order,
            'allowedNextStatuses' => array_map(
                fn (OrderStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                $order->status->allowedNextStatuses(),
            ),
        ]);
    }

    public function proof(Payment $payment): StreamedResponse
    {
        abort_if(! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    public function verifyPayment(Request $request, Order $order, Payment $payment): RedirectResponse
    {
        abort_unless($payment->order_id === $order->id, 404);

        $validated = $request->validate([
            'decision' => ['required', Rule::in([PaymentStatus::Verified->value, PaymentStatus::Rejected->value])],
            'notes' => ['nullable', 'string', 'max:500', 'required_if:decision,'.PaymentStatus::Rejected->value],
        ]);

        $decision = PaymentStatus::from($validated['decision']);
        $nextOrderStatus = $decision === PaymentStatus::Verified
            ? OrderStatus::Paid
            : OrderStatus::PaymentRejected;

        if (! $order->status->canTransitionTo($nextOrderStatus)) {
            throw ValidationException::withMessages([
                'status' => "Status pesanan saat ini ({$order->status->label()}) tidak dapat diubah ke {$nextOrderStatus->label()}.",
            ]);
        }

        DB::transaction(function () use ($request, $order, $payment, $decision, $nextOrderStatus, $validated): void {
            $previousStatus = $order->status;

            $payment->update([
                'status' => $decision,
                'notes' => $validated['notes'] ?? null,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $order->update([
                'status' => $nextOrderStatus,
            ]);

            $order->statusHistories()->create([
                'from_status' => $previousStatus,
                'to_status' => $nextOrderStatus,
                'notes' => $validated['notes'] ?? ($decision === PaymentStatus::Verified ? 'Pembayaran disetujui.' : 'Pembayaran ditolak.'),
                'changed_by' => $request->user()->id,
                'changed_at' => now(),
            ]);
        });

        $message = $decision === PaymentStatus::Verified
            ? 'Pembayaran berhasil diverifikasi.'
            : 'Pembayaran ditolak.';

        return back()->with('success', $message);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $nextStatus = OrderStatus::from($validated['status']);

        if (! $order->status->canTransitionTo($nextStatus)) {
            throw ValidationException::withMessages([
                'status' => "Transisi dari {$order->status->label()} ke {$nextStatus->label()} tidak diizinkan.",
            ]);
        }

        DB::transaction(function () use ($request, $order, $nextStatus, $validated): void {
            $previousStatus = $order->status;

            $order->update([
                'status' => $nextStatus,
            ]);

            if (in_array($nextStatus, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::ReadyForPickup, OrderStatus::Completed], true)) {
                $order->payments()
                    ->where('status', PaymentStatus::Pending)
                    ->update([
                        'status' => PaymentStatus::Verified,
                        'verified_by' => $request->user()->id,
                        'verified_at' => now(),
                    ]);
            }

            $order->statusHistories()->create([
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'notes' => $validated['notes'] ?? null,
                'changed_by' => $request->user()->id,
                'changed_at' => now(),
            ]);
        });

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }
}
