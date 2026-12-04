<?php

use App\Models\Order;
use App\Models\Store;
use App\Models\SystemSetting;
use App\Models\User;

test('admin can browse the order registry and filter late active orders', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
    $merchant = User::factory()->create(['role' => 'merchant', 'status' => 'active']);
    $store = Store::factory()->create(['user_id' => $merchant->id]);

    $order = Order::withoutGlobalScopes()->create([
        'order_number' => 'MB-ADMIN-DELAYED',
        'customer_id' => $customer->id,
        'store_id' => $store->id,
        'status' => 'pending',
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'subtotal' => 100,
        'delivery_fee' => 49,
        'service_fee' => 5,
        'discount_amount' => 0,
        'total_amount' => 154,
    ]);
    $order->forceFill(['created_at' => now()->subMinutes(50), 'updated_at' => now()->subMinutes(50)])->saveQuietly();

    SystemSetting::set('delay_threshold_minutes', '35');

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['status' => 'delayed']))
        ->assertOk()
        ->assertSee('Order registry')
        ->assertSee($order->order_number)
        ->assertSee('Delayed');
});

test('non-admin accounts cannot access super admin order registry', function () {
    $cashier = User::factory()->create(['role' => 'cashier', 'status' => 'active']);

    $this->actingAs($cashier)
        ->get(route('admin.orders.index'))
        ->assertForbidden();
});
