<?php

use App\Models\User;
use App\Services\SharedPanelAuthentication;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

test('login screen is available to platform users', function () {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertSee('Use your customer, rider, management, or admin account to sign in here.')
        ->assertSee(route('login.social.google'))
        ->assertSee(route('login.social.facebook'))
        ->assertDontSee(route('login.social.apple'))
        ->assertDontSee(route('login.phone'))
        ->assertDontSee('open the management sign-in');
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('management accounts can authenticate using the login screen', function () {
    $panelAuthentication = Mockery::mock(SharedPanelAuthentication::class);
    $panelAuthentication->shouldReceive('authenticate')
        ->once()
        ->with('staff@example.com', 'management-password')
        ->andReturn([
            'ok' => true,
            'panel' => 'management',
            'role' => 'platform_staff',
            'url' => '/A-management/orders.php?tab=kanban',
            'data' => ['id' => 1],
        ]);
    $panelAuthentication->shouldReceive('startPanelSession')->once();
    $this->app->instance(SharedPanelAuthentication::class, $panelAuthentication);

    $response = $this->post('/login', [
        'email' => 'staff@example.com',
        'password' => 'management-password',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/A-management/orders.php?tab=kanban');
});

test('legacy super admins authenticate into the Laravel admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin',
        'status' => 'active',
    ]);
    $authentication = [
        'ok' => true,
        'panel' => 'admin',
        'role' => 'super_admin',
        'url' => '/admin/dashboard',
        'data' => ['id' => 17],
    ];
    $panelAuthentication = Mockery::mock(SharedPanelAuthentication::class);
    $panelAuthentication->shouldReceive('authenticate')
        ->once()
        ->with('admin@example.com', 'admin-password')
        ->andReturn($authentication);
    $panelAuthentication->shouldReceive('provisionSuperAdminUser')
        ->once()
        ->with($authentication, 'admin-password')
        ->andReturn($admin);
    $panelAuthentication->shouldNotReceive('startPanelSession');
    $this->app->instance(SharedPanelAuthentication::class, $panelAuthentication);

    $response = $this->post('/login', [
        'email' => 'admin@example.com',
        'password' => 'admin-password',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('admin.dashboard'));
});

test('legacy riders authenticate into the Laravel rider dashboard', function () {
    $rider = User::factory()->create([
        'role' => 'rider',
        'status' => 'active',
    ]);
    $authentication = [
        'ok' => true,
        'panel' => 'rider',
        'role' => 'rider',
        'url' => '/rider/dashboard',
        'data' => ['id' => 42],
    ];
    $panelAuthentication = Mockery::mock(SharedPanelAuthentication::class);
    $panelAuthentication->shouldReceive('authenticate')
        ->once()
        ->with('rider@example.com', 'rider-password')
        ->andReturn($authentication);
    $panelAuthentication->shouldReceive('provisionRiderUser')
        ->once()
        ->with($authentication, 'rider-password')
        ->andReturn($rider);
    $panelAuthentication->shouldNotReceive('startPanelSession');
    $this->app->instance(SharedPanelAuthentication::class, $panelAuthentication);

    $response = $this->post('/login', [
        'email' => 'rider@example.com',
        'password' => 'rider-password',
    ]);

    $this->assertAuthenticatedAs($rider);
    $response->assertRedirect(route('rider.dashboard'));
});

test('legacy rider entry URL forwards to the Laravel dashboard', function () {
    $this->get('/A-rider')->assertRedirect(route('rider.dashboard'));
});

test('legacy rider login reports account-link conflicts instead of opening the old dashboard', function () {
    $authentication = [
        'ok' => true,
        'panel' => 'rider',
        'role' => 'rider',
        'url' => '/rider/dashboard',
        'data' => ['id' => 42],
    ];
    $panelAuthentication = Mockery::mock(SharedPanelAuthentication::class);
    $panelAuthentication->shouldReceive('authenticate')->once()->andReturn($authentication);
    $panelAuthentication->shouldReceive('provisionRiderUser')->once()->andReturnNull();
    $panelAuthentication->shouldNotReceive('startPanelSession');
    $this->app->instance(SharedPanelAuthentication::class, $panelAuthentication);

    $response = $this->from('/login')->post('/login', [
        'email' => 'rider@example.com',
        'password' => 'rider-password',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login')
        ->assertSessionHasErrors('email');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('users with an expired logout token are signed out without weakening other csrf checks', function () {
    $this->app->bind(ValidateCsrfToken::class, function ($app) {
        return new class($app, $app->make(Encrypter::class)) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
    });

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout', ['_token' => 'expired-token'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your session expired. You have been signed out.');

    $this->assertGuest();

    $this->post('/login', ['_token' => 'invalid-token'])
        ->assertStatus(419);
});

test('legacy logout clears the configured Laravel session cookie', function () {
    require_once base_path('admin/config/session.php');

    expect(motobookLaravelSessionCookieName())->toBe(config('session.cookie'));
});

test('authenticated pages are not cached by the browser', function () {
    $user = User::factory()->create([
        'role' => 'customer',
        'status' => 'active',
    ]);

    $response = $this->actingAs($user)->get(route('customer.restaurants'));

    $response->assertSuccessful();
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache');
});

test('login page is not cached by the browser', function () {
    $response = $this->get(route('login'));

    $response->assertSuccessful();
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache');
});

test('authenticated users are redirected away from the login page', function () {
    $user = User::factory()->create(['status' => 'active']);

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect(route('dashboard'));
});
