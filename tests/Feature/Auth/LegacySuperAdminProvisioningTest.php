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

    Schema::connection('management')->create('super_admins', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->nullable();
        $table->string('password');
    });
});

afterEach(function () {
    DB::purge('management');
    config(['database.connections.management' => $this->originalManagementConnection]);
});

test('verified legacy super admin credentials provision a Laravel super admin account', function () {
    $legacyAdminId = DB::connection('management')->table('super_admins')->insertGetId([
        'name' => 'MotoBook Admin',
        'email' => 'ADMIN@example.test',
        'password' => Hash::make('legacy-password'),
    ]);

    $user = app(SharedPanelAuthentication::class)->provisionSuperAdminUser([
        'panel' => 'admin',
        'data' => ['id' => $legacyAdminId],
    ], 'verified-password');

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('super_admin')
        ->and($user->status)->toBe('active')
        ->and($user->legacy_account_source)->toBe('super_admin')
        ->and($user->legacy_account_id)->toBe($legacyAdminId)
        ->and(Hash::check('verified-password', $user->password))->toBeTrue();
});

test('legacy super admin provisioning refuses to take over an email owned by another role', function () {
    $legacyAdminId = DB::connection('management')->table('super_admins')->insertGetId([
        'name' => 'MotoBook Admin',
        'email' => 'existing@example.test',
        'password' => Hash::make('legacy-password'),
    ]);
    $existingUser = User::factory()->create([
        'email' => 'existing@example.test',
        'role' => 'customer',
        'status' => 'active',
    ]);

    $user = app(SharedPanelAuthentication::class)->provisionSuperAdminUser([
        'panel' => 'admin',
        'data' => ['id' => $legacyAdminId],
    ], 'verified-password');

    expect($user)->toBeNull()
        ->and($existingUser->fresh()->role)->toBe('customer')
        ->and(User::query()->count())->toBe(1);
});

test('super admin provisioning only accepts verified admin panel accounts', function () {
    $legacyAdminId = DB::connection('management')->table('super_admins')->insertGetId([
        'name' => 'MotoBook Admin',
        'email' => 'admin@example.test',
        'password' => Hash::make('legacy-password'),
    ]);
    $authentication = ['panel' => 'rider', 'data' => ['id' => $legacyAdminId]];

    expect(app(SharedPanelAuthentication::class)->provisionSuperAdminUser($authentication, 'verified-password'))
        ->toBeNull()
        ->and(app(SharedPanelAuthentication::class)->provisionSuperAdminUser([
            'panel' => 'admin',
            'data' => ['id' => $legacyAdminId],
        ], ''))
        ->toBeNull()
        ->and(User::query()->count())->toBe(0);
});
