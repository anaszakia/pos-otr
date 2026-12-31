<?php

namespace App\Http\Controllers;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\JastipSession;
use App\Models\Order;
use App\Models\SessionMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class OnSpotOrderController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('on-spot/Index', [
            'sessions' => JastipSession::forOnSpotSelection(),
        ]);
    }

    public function create(JastipSession $jastipSession): Response
    {
        $menus = $jastipSession->menus()
            ->where('is_available', true)
            ->orderBy('name')
            ->get();

        $paymentMethods = array_map(
            fn (PaymentMethod $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
            ],
            PaymentMethod::cases(),
        );

        return Inertia::render('on-spot/Create', [
            'session' => $jastipSession->only(['id', 'name', 'status', 'scheduled_at']),
            'menus' => $menus,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function store(Request $request): RedirectResponse|HttpResponse
    {
        $validated = $request->validate([
            'jastip_session_id' => ['nullable', 'exists:jastip_sessions,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'is_paid_now' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.session_menu_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $paymentMethod = PaymentMethod::from($validated['payment_method']);
        $isPaidNow = true;

        $order = DB::transaction(function () use ($request, $validated, $paymentMethod, $isPaidNow): Order {
            $menuIds = collect($validated['items'])->pluck('session_menu_id')->all();

            $menus = SessionMenu::query()
                ->whereIn('id', $menuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $orderItemsPayload = [];
            $totalAmount = 0;

            foreach ($validated['items'] as $item) {
                $menu = $menus->get($item['session_menu_id']);

                if (! $menu || ! $menu->is_available) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu menu yang dipilih tidak tersedia.',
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

            $orderStatus = $isPaidNow ? OrderStatus::Completed : OrderStatus::PendingVerification;
            $paymentStatus = $isPaidNow ? PaymentStatus::Verified : PaymentStatus::Pending;

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'source' => OrderSource::OnSpot,
                'jastip_session_id' => $validated['jastip_session_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_whatsapp' => null,
                'total_amount' => $totalAmount,
                'status' => $orderStatus,
                'notes' => $validated['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            $order->items()->createMany($orderItemsPayload);

            $order->payments()->create([
                'method' => $paymentMethod,
                'amount' => $totalAmount,
                'status' => $paymentStatus,
                'paid_at' => $isPaidNow ? now() : null,
                'verified_by' => $isPaidNow ? $request->user()->id : null,
                'verified_at' => $isPaidNow ? now() : null,
            ]);

            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => $orderStatus,
                'notes' => 'Transaksi on the spot dicatat oleh kasir ('.$paymentMethod->label().').',
                'changed_by' => $request->user()->id,
                'changed_at' => now(),
            ]);

            return $order;
        });

        return Inertia::location(route('orders.thermal', $order));
    }

    private function generateOrderNumber(): string
    {
        return 'OTS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }
}
