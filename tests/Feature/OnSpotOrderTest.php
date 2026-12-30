<?php

use App\Enums\JastipSessionStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\JastipSession;
use App\Models\Order;
use App\Models\User;

test('cashier can record cash on the spot transaction as completed and verified', function () {
    $cashier = User::factory()->create();

    $session = JastipSession::create([
        'name' => 'Sesi Harian',
        'scheduled_at' => now()->addDay(),
        'order_deadline_at' => now()->addHours(12),
        'status' => JastipSessionStatus::Open,
    ]);

    $menu = $session->menus()->create([
        'name' => 'Kopi Susu',
        'price' => 15000,
        'is_stock_limited' => true,
        'stock_quantity' => 5,
        'is_available' => true,
    ]);

    $response = $this->actingAs($cashier)->post(route('on-spot.store'), [
        'customer_name' => 'Walk-in Buyer',
        'payment_method' => PaymentMethod::Cash->value,
        'items' => [
            ['session_menu_id' => $menu->id, 'quantity' => 2],
        ],
    ]);

    $order = Order::first();

    expect($order)->not->toBeNull()
        ->and($order->source)->toBe(OrderSource::OnSpot)
        ->and($order->status)->toBe(OrderStatus::Completed)
        ->and($order->total_amount)->toBe(30000)
        ->and($order->customer_whatsapp)->toBeNull()
        ->and($menu->fresh()->stock_quantity)->toBe(3);

    $payment = $order->payments()->first();
    expect($payment->method)->toBe(PaymentMethod::Cash)
        ->and($payment->status)->toBe(PaymentStatus::Verified)
        ->and($payment->verified_by)->toBe($cashier->id);

    $response->assertRedirect(route('orders.show', $order));
});

test('cashier can record transfer on the spot transaction as pending when not yet confirmed', function () {
    $cashier = User::factory()->create();

    $session = JastipSession::create([
        'name' => 'Sesi Harian 2',
        'scheduled_at' => now()->addDay(),
        'order_deadline_at' => now()->addHours(12),
        'status' => JastipSessionStatus::Open,
    ]);

    $menu = $session->menus()->create([
        'name' => 'Roti Bakar',
        'price' => 12000,
        'is_stock_limited' => false,
        'is_available' => true,
    ]);

    $this->actingAs($cashier)->post(route('on-spot.store'), [
        'customer_name' => 'Rina',
        'payment_method' => PaymentMethod::Transfer->value,
        'is_paid_now' => false,
        'items' => [
            ['session_menu_id' => $menu->id, 'quantity' => 1],
        ],
    ])->assertRedirect();

    $order = Order::first();
    $payment = $order->payments()->first();

    expect($order->status)->toBe(OrderStatus::PendingVerification)
        ->and($payment->method)->toBe(PaymentMethod::Transfer)
        ->and($payment->status)->toBe(PaymentStatus::Pending);
});
