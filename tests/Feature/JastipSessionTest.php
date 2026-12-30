<?php

use App\Enums\JastipSessionStatus;
use App\Models\JastipSession;
use App\Models\SessionMenu;
use App\Models\User;

test('authenticated user can create a jastip session as draft', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('jastip-sessions.store'), [
        'name' => 'PO Sabtu Minggu',
        'scheduled_at' => now()->addDays(2)->toDateTimeString(),
        'order_deadline_at' => now()->addDay()->toDateTimeString(),
        'description' => 'Sesi jastip akhir pekan',
    ]);

    $session = JastipSession::first();

    expect($session)->not->toBeNull()
        ->and($session->status)->toBe(JastipSessionStatus::Draft)
        ->and($session->name)->toBe('PO Sabtu Minggu');

    $response->assertRedirect(route('jastip-sessions.show', $session));
});

test('user can add limited and unlimited stock menus to a session', function () {
    $user = User::factory()->create();
    $session = JastipSession::create([
        'name' => 'Sesi Menu',
        'scheduled_at' => now()->addDays(2),
        'order_deadline_at' => now()->addDay(),
        'status' => JastipSessionStatus::Draft,
    ]);

    $this->actingAs($user)->post(route('jastip-sessions.menus.store', $session), [
        'name' => 'Nasi Box',
        'price' => 25000,
        'is_stock_limited' => true,
        'stock_quantity' => 20,
        'is_available' => true,
    ])->assertRedirect();

    $this->actingAs($user)->post(route('jastip-sessions.menus.store', $session), [
        'name' => 'Es Teh Manis',
        'price' => 5000,
        'is_stock_limited' => false,
        'is_available' => true,
    ])->assertRedirect();

    $limited = SessionMenu::where('name', 'Nasi Box')->first();
    $unlimited = SessionMenu::where('name', 'Es Teh Manis')->first();

    expect($limited->is_stock_limited)->toBeTrue()
        ->and($limited->stock_quantity)->toBe(20)
        ->and($limited->hasSufficientStock(20))->toBeTrue()
        ->and($limited->hasSufficientStock(21))->toBeFalse();

    expect($unlimited->is_stock_limited)->toBeFalse()
        ->and($unlimited->stock_quantity)->toBeNull()
        ->and($unlimited->hasSufficientStock(999))->toBeTrue();
});

test('session can be opened only with at least one menu and closed sessions reject menu changes', function () {
    $user = User::factory()->create();
    $session = JastipSession::create([
        'name' => 'Sesi Validasi',
        'scheduled_at' => now()->addDays(2),
        'order_deadline_at' => now()->addDay(),
        'status' => JastipSessionStatus::Draft,
    ]);

    $this->actingAs($user)
        ->post(route('jastip-sessions.open', $session))
        ->assertSessionHasErrors('status');

    $session->menus()->create([
        'name' => 'Risol Mayo',
        'price' => 8000,
        'is_stock_limited' => false,
        'is_available' => true,
    ]);

    $this->actingAs($user)
        ->post(route('jastip-sessions.open', $session))
        ->assertRedirect();

    expect($session->fresh()->status)->toBe(JastipSessionStatus::Open);

    $this->actingAs($user)
        ->post(route('jastip-sessions.close', $session))
        ->assertRedirect();

    expect($session->fresh()->status)->toBe(JastipSessionStatus::Closed);

    $this->actingAs($user)
        ->post(route('jastip-sessions.menus.store', $session), [
            'name' => 'Menu Baru Setelah Tutup',
            'price' => 10000,
            'is_stock_limited' => false,
        ])
        ->assertSessionHasErrors('session');
});
