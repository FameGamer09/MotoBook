<?php

use App\Models\User;
use App\Services\SharedPanelAuthentication;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->originalManagementConnection = config('database.connections.management');
    config([
        'database.connections.management' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);
    DB::purge('management');

    Schema::connection('management')->create('riders', function (Blueprint $table): void {
        $table->id();
        $table->string('full_name');
        $table->string('email')->nullable();
        $table->string('phone')->nullable();
        $table->string('vehicle_type')->nullable();
        $table->string('vehicle_plate')->nullable();
        $table->string('license_number')->nullable();
        $table->string('status')->nullable();
        $table->string('duty_status')->nullable();
        $table->decimal('avg_rating', 3, 2)->default(0);
        $table->unsignedInteger('total_deliveries')->default(0);
    });
});

afterEach(function () {
    DB::purge('management');
    config(['database.connections.management' => $this->originalManagementConnection]);
});

test('verified legacy rider credentials provision a Laravel rider account and profile', function () {
    $legacyRiderId = DB::connection('management')->table('riders')->insertGetId([
        'full_name' => 'Angela Salmorin',
        'email' => 'ANGELA@example.test',
        'phone' => '09171234567',
        'vehicle_type' => 'motorcycle',
        'vehicle_plate' => 'ABC-1234',
        'license_number' => 'N01-23-456789',
        'status' => 'active',
        'duty_status' => 'offline',
        'avg_rating' => 5.0,
        'total_deliveries' => 4,
    ]);

    $user = app(SharedPanelAuthentication::class)->provisionRiderUser([
        'panel' => 'rider',
        'data' => ['id' => $legacyRiderId],
    ], 'verified-password');

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('rider')
        ->and($user->status)->toBe('active')
        ->and($user->legacy_account_source)->toBe('rider')
        ->and($user->legacy_account_id)->toBe($legacyRiderId)
        ->and(Hash::check('verified-password', $user->password))->toBeTrue()
        ->and($user->riderProfile->plate_number)->toBe('ABC-1234')
        ->and($user->riderProfile->is_verified)->toBeTrue()
        ->and($user->riderProfile->total_deliveries)->toBe(4)
        ->and($user->wallet)->not->toBeNull();
});

test('legacy rider provisioning refuses to take over an email owned by another role', function () {
    $legacyRiderId = DB::connection('management')->table('riders')->insertGetId([
        'full_name' => 'Rider Account',
        'email' => 'existing@example.test',
        'status' => 'active',
        'duty_status' => 'offline',
    ]);
    $existingUser = User::factory()->create([
        'email' => 'existing@example.test',
        'role' => 'customer',
        'status' => 'active',
    ]);

    $user = app(SharedPanelAuthentication::class)->provisionRiderUser([
        'panel' => 'rider',
        'data' => ['id' => $legacyRiderId],
    ], 'verified-password');

    expect($user)->toBeNull()
        ->and($existingUser->fresh()->role)->toBe('customer')
        ->and(User::query()->count())->toBe(1);
});
