<?php

use App\Models\Rider;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('admin can onboard a partnership store and its owner account', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->post(route('admin.merchants.store'), [
            'store_name' => 'Harbor Cafe',
            'category' => 'Cafe',
            'branch_address' => 'Calapan City, Oriental Mindoro',
            'latitude' => '13.4110',
            'longitude' => '121.1800',
            'contact_phone' => '09170000000',
            'contact_email' => 'store@example.test',
            'tax_id' => 'TIN-12345',
            'business_permit' => UploadedFile::fake()->create('permit.pdf', 100, 'application/pdf'),
            'operating_hours' => '08:00 - 22:00',
            'commission_rate' => '10.00',
            'owner_name' => 'Store Owner',
            'owner_email' => 'owner@example.test',
            'owner_password' => 'temporary-password',
        ])
        ->assertRedirect(route('admin.merchants.index'));

    $owner = User::where('email', 'owner@example.test')->firstOrFail();
    $store = Store::where('user_id', $owner->id)->firstOrFail();

    expect($owner->role)->toBe('merchant')
        ->and($owner->status)->toBe('inactive')
        ->and(Hash::check('temporary-password', $owner->password))->toBeTrue()
        ->and((float) $store->latitude)->toBe(13.411)
        ->and((float) $store->longitude)->toBe(121.18)
        ->and($store->contact_email)->toBe('store@example.test')
        ->and($store->tax_id)->toBe('TIN-12345')
        ->and($store->is_verified)->toBeFalse();
    Storage::disk('public')->assertExists($store->business_permit_path);
});

test('partnership store form uses a map picker instead of visible coordinate fields', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->get(route('admin.merchants.index'))
        ->assertSuccessful()
        ->assertSee('data-address-target="branch_address"', false)
        ->assertSee('data-address-search', false)
        ->assertSee('data-location-map', false)
        ->assertSee('data-boundary-url="', false)
        ->assertSee('type="hidden" id="latitude" name="latitude"', false)
        ->assertSee('type="hidden" id="longitude" name="longitude"', false)
        ->assertDontSee('name="latitude" type="number"', false)
        ->assertDontSee('name="longitude" type="number"', false);
});

test('partnership store onboarding requires a selected map location', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->post(route('admin.merchants.store'), [
            'store_name' => 'Harbor Cafe',
            'category' => 'Cafe',
            'branch_address' => 'Roxas City',
            'commission_rate' => '10.00',
            'owner_name' => 'Store Owner',
            'owner_email' => 'owner@example.test',
            'owner_password' => 'temporary-password',
        ])
        ->assertSessionHasErrors(['latitude', 'longitude']);

    $this->assertDatabaseMissing('users', ['email' => 'owner@example.test']);
});

test('partnership store onboarding rejects locations outside Oriental Mindoro', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->post(route('admin.merchants.store'), [
            'store_name' => 'Harbor Cafe',
            'category' => 'Cafe',
            'branch_address' => 'Roxas City, Capiz',
            'latitude' => '11.5850',
            'longitude' => '122.7511',
            'commission_rate' => '10.00',
            'owner_name' => 'Store Owner',
            'owner_email' => 'outside-owner@example.test',
            'owner_password' => 'temporary-password',
        ])
        ->assertSessionHasErrors(['latitude']);

    $this->assertDatabaseMissing('users', ['email' => 'outside-owner@example.test']);
});

test('admin can create an unverified rider account', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)
        ->post(route('admin.riders.store'), [
            'name' => 'Rider Two',
            'email' => 'rider-two@example.test',
            'phone' => '09171112222',
            'vehicle_type' => 'motorcycle',
            'plate_number' => 'ABC-1234',
            'license_number' => 'LIC-1234',
            'password' => 'temporary-password',
        ])
        ->assertRedirect(route('admin.riders.index'));

    $riderUser = User::where('email', 'rider-two@example.test')->firstOrFail();
    $rider = Rider::where('user_id', $riderUser->id)->firstOrFail();

    expect($riderUser->role)->toBe('rider')
        ->and($rider->status)->toBe('offline')
        ->and($rider->is_verified)->toBeFalse();
});
