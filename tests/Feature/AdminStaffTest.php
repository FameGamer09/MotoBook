<?php

use App\Models\Store;
use App\Models\User;

test('admin can choose and create a staff role', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->get(route('admin.staff.index'))
        ->assertOk()
        ->assertSee('name="role"', false)
        ->assertSee('value="ops_manager"', false)
        ->assertDontSee('value="inventory_manager"', false)
        ->assertSee(route('admin.merchants.index'), false);

    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'Support User',
            'email' => 'support@example.test',
            'password' => 'temporary-password',
            'role' => 'support',
        ])
        ->assertRedirect(route('admin.staff.index'));

    $staff = User::query()->where('email', 'support@example.test')->firstOrFail();

    expect($staff->role)->toBe('support');

    $this->actingAs($admin)
        ->get(route('admin.staff.index'))
        ->assertSee('Support User')
        ->assertSee('Support Representative');

    $this->actingAs($admin)
        ->patch(route('admin.staff.status', $staff), ['status' => 'inactive'])
        ->assertRedirect();

    $this->assertDatabaseHas('users', [
        'id' => $staff->id,
        'status' => 'inactive',
    ]);
});

test('store manager requires an assigned store', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'Store Manager',
            'email' => 'manager@example.test',
            'password' => 'temporary-password',
            'role' => 'store_manager',
        ])
        ->assertSessionHasErrors('assigned_store_id');

    $store = Store::factory()->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->post(route('admin.staff.store'), [
            'name' => 'Store Manager',
            'email' => 'manager@example.test',
            'password' => 'temporary-password',
            'role' => 'store_manager',
            'assigned_store_id' => $store->id,
        ])
        ->assertRedirect(route('admin.staff.index'));

    $staff = User::query()->where('email', 'manager@example.test')->firstOrFail();

    expect($staff->role)->toBe('store_manager')
        ->and($staff->assigned_store_id)->toBe($store->id)
        ->and($staff->currentStore()->is($store))->toBeTrue();

    $this->actingAs($staff)
        ->get(route('merchant.dashboard'))
        ->assertOk();
});

test('staff creation rejects roles outside the selectable staff roles', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    foreach (['super_admin', 'inventory_manager'] as $role) {
        $email = "unavailable-{$role}@example.test";

        $this->actingAs($admin)
            ->post(route('admin.staff.store'), [
                'name' => 'Unavailable Role User',
                'email' => $email,
                'password' => 'temporary-password',
                'role' => $role,
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }
});

test('assigned store list collapses duplicate name and address entries', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $storeData = [
        'user_id' => $admin->id,
        'name' => 'Duplicate Restaurant',
        'address' => '123 Test Road',
    ];
    Store::factory()->create($storeData);
    Store::factory()->create($storeData);

    $response = $this->actingAs($admin)->get(route('admin.staff.index'));

    expect(substr_count($response->getContent(), 'Duplicate Restaurant - 123 Test Road'))->toBe(1);
});

test('retired inventory manager role is hidden and cannot access product tools', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $inventoryManager = User::factory()->create([
        'name' => 'Legacy Inventory Staff',
        'role' => 'inventory_manager',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.staff.index'))
        ->assertOk()
        ->assertDontSee('Legacy Inventory Staff')
        ->assertDontSee('Inventory Manager');

    $this->actingAs($inventoryManager)
        ->get(route('products.index'))
        ->assertForbidden();
});
