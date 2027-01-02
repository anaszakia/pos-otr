<?php

namespace App\Http\Controllers;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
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
            return Inertia::render('orders/Sessions', [
                'sessions' => JastipSession::forOrderSelection(),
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

        $sessionMenus = SessionMenu::query()
            ->where('jastip_session_id', $request->integer('session_id'))
            ->where('is_available', true)
            ->orderBy('name')
            ->get(['id', 'name', 'image_path', 'price', 'is_stock_limited', 'stock_quantity']);

        return Inertia::render('orders/Index', [
            'orders' => $orders,
            'sessions' => $sessions,
            'selectedSession' => $selectedSession,
            'sessionMenus' => $sessionMenus,
            'menuStats' => $menuStats,
            'totalReceivedAmount' => $totalReceivedAmount,
            'filters' => $request->only(['source', 'status', 'session_id', 'search']),
        ]);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jastip_session_id' => ['required', 'exists:jastip_sessions,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_whatsapp' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:8', 'max:20'],
            'customer_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'order_status' => ['required', Rule::in([OrderStatus::Paid->value, OrderStatus::PendingVerification->value])],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.session_menu_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('payment-proofs', config('filesystems.private_upload_disk', 'local'))
            : null;

        $isPaid = $validated['order_status'] === OrderStatus::Paid->value;
        $orderStatus = OrderStatus::from($validated['order_status']);
        $paymentMethod = PaymentMethod::from($validated['payment_method']);

        DB::transaction(function () use ($request, $validated, $proofPath, $isPaid, $orderStatus, $paymentMethod): void {
            $menuIds = collect($validated['items'])->pluck('session_menu_id')->all();

            $menus = SessionMenu::query()
                ->where('jastip_session_id', $validated['jastip_session_id'])
                ->whereIn('id', $menuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $orderItemsPayload = [];
            $totalAmount = 0;

            foreach ($validated['items'] as $item) {
                $menu = $menus->get($item['session_menu_id']);

                if (! $menu) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu menu yang dipilih tidak ditemukan pada sesi ini.',
                    ]);
                }

                $quantity = (int) $item['quantity'];

                if (! $menu->hasSufficientStock($quantity)) {
                    throw ValidationException::withMessages([
                        'items' => "Stok untuk menu {$menu->name} tidak mencukupi.",
                    ]);
                }

                if ($menu->is_stock_limited) {
                    $menu->decrement('stock_quantity', $quantity);
                }

                $subtotal = $menu->price * $quantity;
                $totalAmount += $subtotal;

                $orderItemsPayload[] = [
                    'session_menu_id' => $menu->id,
                    'item_name' => $menu->name,
                    'unit_price' => $menu->price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $whatsapp = null;
            if (! empty($validated['customer_whatsapp'])) {
                $digits = preg_replace('/\D+/', '', $validated['customer_whatsapp']) ?? '';
                $whatsapp = str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
            }

            $order = Order::create([
                'order_number' => 'JST-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'source' => OrderSource::Jastip,
                'jastip_session_id' => $validated['jastip_session_id'],
                'customer_name' => $validated['customer_name'],
                'customer_whatsapp' => $whatsapp,
                'customer_address' => $validated['customer_address'],
                'total_amount' => $totalAmount,
                'status' => $orderStatus,
                'notes' => $validated['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            $order->items()->createMany($orderItemsPayload);

            $order->payments()->create([
                'method' => $paymentMethod,
                'amount' => $totalAmount,
                'status' => $isPaid ? PaymentStatus::Verified : PaymentStatus::Pending,
                'proof_path' => $proofPath,
                'paid_at' => $isPaid ? now() : null,
                'verified_by' => $isPaid ? $request->user()->id : null,
                'verified_at' => $isPaid ? now() : null,
            ]);

            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => $orderStatus,
                'notes' => 'Pesanan manual (WA) ditambahkan oleh admin.',
                'changed_by' => $request->user()->id,
                'changed_at' => now(),
            ]);
        });

        return back()->with('success', 'Pesanan manual berhasil ditambahkan.');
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
        $privateDisk = config('filesystems.private_upload_disk', 'local');
        abort_if(! $payment->proof_path || ! Storage::disk($privateDisk)->exists($payment->proof_path), 404);

        return Storage::disk($privateDisk)->response($payment->proof_path);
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
