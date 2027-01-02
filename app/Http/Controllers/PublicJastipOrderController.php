<?php

namespace App\Http\Controllers;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\JastipSession;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\SessionMenu;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicJastipOrderController extends Controller
{
    public function index(): Response
    {
        JastipSession::syncExpiredStatuses();

        $sessions = JastipSession::forPublicListing()
            ->map(function (JastipSession $session): array {
                return [
                    'id' => $session->id,
                    'name' => $session->name,
                    'scheduled_at' => $session->scheduled_at,
                    'order_start_at' => $session->order_start_at,
                    'order_deadline_at' => $session->order_deadline_at,
                    'description' => $session->description,
                    'pickup_location' => $session->pickup_location,
                    'menus_count' => $session->menus_count,
                    'display_status' => $session->display_status,
                ];
            })
            ->sortBy(fn (array $session): int => match ($session['display_status']) {
                'open' => 0,
                'coming_soon' => 1,
                default => 2,
            })
            ->values();

        return Inertia::render('public/jastip/Index', [
            'sessions' => $sessions,
        ]);
    }

    public function show(JastipSession $jastipSession): Response
    {
        abort_unless($jastipSession->isAcceptingOrders(), 404);

        $jastipSession->load([
            'menus' => fn ($query) => $query->where('is_available', true)->orderBy('name'),
        ]);

        return Inertia::render('public/jastip/Show', [
            'session' => $jastipSession,
            'paymentSettings' => PaymentSetting::activeOrdered(),
        ]);
    }

    public function store(Request $request, JastipSession $jastipSession): RedirectResponse
    {
        if ($request->filled('website')) {
            abort(422, 'Permintaan tidak valid.');
        }

        if (! $jastipSession->isAcceptingOrders()) {
            throw ValidationException::withMessages([
                'session' => 'Sesi jastip ini sudah ditutup atau melewati batas pemesanan.',
            ]);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_whatsapp' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:8', 'max:20'],
            'customer_address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.session_menu_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $proofPath = $request->file('proof')->store('payment-proofs', config('filesystems.private_upload_disk', 'local'));

        $order = DB::transaction(function () use ($jastipSession, $validated, $proofPath): Order {
            $menuIds = collect($validated['items'])->pluck('session_menu_id')->all();

            $menus = SessionMenu::query()
                ->where('jastip_session_id', $jastipSession->id)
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
                        'items' => 'Salah satu menu yang dipilih tidak tersedia pada sesi ini.',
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

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'source' => OrderSource::Jastip,
                'jastip_session_id' => $jastipSession->id,
                'customer_name' => $validated['customer_name'],
                'customer_whatsapp' => $this->normalizeWhatsapp($validated['customer_whatsapp']),
                'customer_address' => $validated['customer_address'],
                'total_amount' => $totalAmount,
                'status' => OrderStatus::PendingVerification,
                'notes' => $validated['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            $order->items()->createMany($orderItemsPayload);

            $order->payments()->create([
                'method' => PaymentMethod::Transfer,
                'amount' => $totalAmount,
                'status' => PaymentStatus::Pending,
                'proof_path' => $proofPath,
                'paid_at' => now(),
            ]);

            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => OrderStatus::PendingVerification,
                'notes' => 'Pesanan jastip dibuat dan bukti transfer diunggah.',
                'changed_by' => null,
                'changed_at' => now(),
            ]);

            return $order;
        });

        return redirect()
            ->route('jastip.confirmation', $order->order_number)
            ->with('success', 'Pesanan berhasil dikirim dan menunggu verifikasi pembayaran.');
    }

    public function confirmation(string $orderNumber): Response
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['session:id,name,scheduled_at,pickup_location', 'items'])
            ->firstOrFail();

        return Inertia::render('public/jastip/Confirmation', [
            'order' => $order,
        ]);
    }

    public function receipt(string $orderNumber): HttpResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['session:id,name,scheduled_at,pickup_location', 'items', 'payments'])
            ->firstOrFail();

        return Pdf::loadView('orders.receipt', ['order' => $order])
            ->setPaper('a5', 'portrait')
            ->download("bukti-pesanan-{$order->order_number}.pdf");
    }

    public function track(Request $request): Response
    {
        $code = Str::upper(trim($request->string('order_number')->toString()));
        $order = null;
        $notFound = false;

        if ($code !== '') {
            $order = Order::query()
                ->where('order_number', $code)
                ->with([
                    'session:id,name,scheduled_at,pickup_location',
                    'items',
                    'statusHistories' => fn ($query) => $query
                        ->select(['id', 'order_id', 'from_status', 'to_status', 'notes', 'changed_at'])
                        ->latest('changed_at'),
                ])
                ->first();

            $notFound = $order === null;
        }

        return Inertia::render('public/jastip/Track', [
            'searchedCode' => $code,
            'order' => $order,
            'notFound' => $notFound,
        ]);
    }

    public function downloadQris(PaymentSetting $paymentSetting): StreamedResponse
    {
        $publicDisk = config('filesystems.public_upload_disk', 'public');
        abort_unless($paymentSetting->is_active && $paymentSetting->type === 'qris' && $paymentSetting->qris_image_path, 404);
        abort_unless(Storage::disk($publicDisk)->exists($paymentSetting->qris_image_path), 404);

        $filename = 'qris-'.Str::slug($paymentSetting->name).'.jpg';

        return Storage::disk($publicDisk)->download($paymentSetting->qris_image_path, $filename);
    }

    private function generateOrderNumber(): string
    {
        return 'JST-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    private function normalizeWhatsapp(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
