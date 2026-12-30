<?php

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('guest cannot access private transfer proof', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('proof.jpg')->store('payment-proofs', 'local');

    $order = Order::create([
        'order_number' => 'JST-20261230-ABC123',
        'source' => OrderSource::Jastip,
        'customer_name' => 'Budi',
        'total_amount' => 50000,
        'status' => OrderStatus::PendingVerification,
        'ordered_at' => now(),
    ]);

    $payment = $order->payments()->create([
        'method' => PaymentMethod::Transfer,
        'amount' => 50000,
        'status' => PaymentStatus::Pending,
        'proof_path' => $path,
    ]);

    $this->get(route('orders.payments.proof', $payment))
        ->assertRedirect(route('login'));
});

test('seller can verify payment and progress order status with history', function () {
    $user = User::factory()->create();

    $order = Order::create([
        'order_number' => 'JST-20261230-DEF456',
        'source' => OrderSource::Jastip,
        'customer_name' => 'Siti',
        'total_amount' => 45000,
        'status' => OrderStatus::PendingVerification,
        'ordered_at' => now(),
    ]);

    $payment = $order->payments()->create([
        'method' => PaymentMethod::Transfer,
        'amount' => 45000,
        'status' => PaymentStatus::Pending,
    ]);

    $this->actingAs($user)
        ->post(route('orders.payments.verify', [$order, $payment]), [
            'decision' => PaymentStatus::Verified->value,
            'notes' => 'Transfer masuk',
        ])
        ->assertRedirect();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Verified)
        ->and($payment->fresh()->verified_by)->toBe($user->id)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);

    $this->actingAs($user)
        ->post(route('orders.status.update', $order), [
            'status' => OrderStatus::Processing->value,
            'notes' => 'Sedang dimasak',
        ])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and($order->statusHistories()->count())->toBe(2);
});

test('invalid status transitions are rejected and payment rejection requires reason', function () {
    $user = User::factory()->create();

    $order = Order::create([
        'order_number' => 'JST-20261230-GHI789',
        'source' => OrderSource::Jastip,
        'customer_name' => 'Andi',
        'total_amount' => 30000,
        'status' => OrderStatus::PendingVerification,
        'ordered_at' => now(),
    ]);

    $payment = $order->payments()->create([
        'method' => PaymentMethod::Transfer,
        'amount' => 30000,
        'status' => PaymentStatus::Pending,
    ]);

    $this->actingAs($user)
        ->post(route('orders.payments.verify', [$order, $payment]), [
            'decision' => PaymentStatus::Rejected->value,
            'notes' => '',
        ])
        ->assertSessionHasErrors('notes');

    $this->actingAs($user)
        ->post(route('orders.status.update', $order), [
            'status' => OrderStatus::Completed->value,
        ])
        ->assertSessionHasErrors('status');
});
