<?php

use App\Enums\JastipSessionStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\JastipSession;
use App\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('buyer can submit public jastip order with proof upload and price snapshot', function () {
    Storage::fake('local');

    $session = JastipSession::create([
        'name' => 'PO Weekend',
        'scheduled_at' => now()->addDays(2),
        'order_deadline_at' => now()->addDay(),
        'status' => JastipSessionStatus::Open,
    ]);

    $menu = $session->menus()->create([
        'name' => 'Ayam Geprek',
        'price' => 20000,
        'is_stock_limited' => true,
        'stock_quantity' => 10,
        'is_available' => true,
    ]);

    $proof = UploadedFile::fake()->image('bukti-transfer.jpg');

    $response = $this->post(route('jastip.store', $session), [
        'customer_name' => 'Budi Santoso',
        'customer_whatsapp' => '0812-3456-7890',
        'notes' => 'Tidak pedas',
        'proof' => $proof,
        'items' => [
            [
                'session_menu_id' => $menu->id,
                'quantity' => 3,
            ],
        ],
    ]);

    $order = Order::first();

    expect($order)->not->toBeNull()
        ->and($order->source)->toBe(OrderSource::Jastip)
        ->and($order->status)->toBe(OrderStatus::PendingVerification)
        ->and($order->customer_whatsapp)->toBe('6281234567890')
        ->and($order->total_amount)->toBe(60000)
        ->and($menu->fresh()->stock_quantity)->toBe(7);

    $payment = $order->payments()->first();
    expect($payment->method)->toBe(PaymentMethod::Transfer)
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->amount)->toBe(60000);

    Storage::disk('local')->assertExists($payment->proof_path);

    // Changing menu price later must not affect existing order total
    $menu->update(['price' => 35000]);
    expect($order->fresh()->total_amount)->toBe(60000)
        ->and($order->items()->first()->unit_price)->toBe(20000);

    $response->assertRedirect(route('jastip.confirmation', $order->order_number));
});

test('buyer cannot order from closed session or past deadline', function () {
    Storage::fake('local');

    $closedSession = JastipSession::create([
        'name' => 'Sesi Tutup',
        'scheduled_at' => now()->addDays(2),
        'order_deadline_at' => now()->addDay(),
        'status' => JastipSessionStatus::Closed,
    ]);

    $menu = $closedSession->menus()->create([
        'name' => 'Bakso',
        'price' => 15000,
        'is_stock_limited' => false,
        'is_available' => true,
    ]);

    $this->post(route('jastip.store', $closedSession), [
        'customer_name' => 'Ani',
        'customer_whatsapp' => '081234567890',
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
        'items' => [['session_menu_id' => $menu->id, 'quantity' => 1]],
    ])->assertSessionHasErrors('session');
});

test('buyer cannot order more than available limited stock', function () {
    Storage::fake('local');

    $session = JastipSession::create([
        'name' => 'Sesi Terbatas',
        'scheduled_at' => now()->addDays(2),
        'order_deadline_at' => now()->addDay(),
        'status' => JastipSessionStatus::Open,
    ]);

    $menu = $session->menus()->create([
        'name' => 'Mie Ayam',
        'price' => 18000,
        'is_stock_limited' => true,
        'stock_quantity' => 2,
        'is_available' => true,
    ]);

    $this->post(route('jastip.store', $session), [
        'customer_name' => 'Citra',
        'customer_whatsapp' => '081234567890',
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
        'items' => [['session_menu_id' => $menu->id, 'quantity' => 3]],
    ])->assertSessionHasErrors('items');

    expect($menu->fresh()->stock_quantity)->toBe(2)
        ->and(Order::count())->toBe(0);
});
