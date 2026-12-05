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
