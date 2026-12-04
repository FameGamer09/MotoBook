<?php

use App\Models\User;

test('admin dashboard shows platform operations instead of the inventory dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Total revenue (today)')
        ->assertSee('Monthly revenue')
        ->assertSee('Active riders')
        ->assertSee('Platform rider satisfaction')
        ->assertSee(route('admin.orders.index'), false);
});

test('admin global settings can be saved and are reflected in the application setting store', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'global_delivery_fee' => '65.00',
            'bulk_min_orders' => 4,
            'bulk_discount_percent' => '12.5',
            'delay_threshold_minutes' => 40,
            'max_refund_amount' => '750.00',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('system_settings', ['key' => 'global_delivery_fee', 'value' => '65.00']);
    $this->assertDatabaseHas('system_settings', ['key' => 'delay_threshold_minutes', 'value' => '40']);
});
