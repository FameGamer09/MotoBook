<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\SharedPanelAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, SharedPanelAuthentication $panelAuthentication): RedirectResponse
    {
        if ($request->authenticate()) {
            $user = $request->user();
            $password = $request->string('password')->toString();

            if ($user?->isMerchant() && $user->status === 'active') {
                try {
                    if (in_array($user->legacy_account_source, ['staff', 'store_owner'], true)
                        && $user->legacy_account_id !== null) {
                        $authentication = $panelAuthentication->authenticate($user->email, $password);
                        $sourceMatches = $user->legacy_account_source === 'staff'
                            ? ($authentication['panel'] ?? null) === 'management'
                                && ($authentication['data']['id'] ?? null) === (int) $user->legacy_account_id
                                && ($authentication['role'] ?? null) === 'store_staff'
                            : ($authentication['panel'] ?? null) === 'management'
                                && ($authentication['data']['id'] ?? null) === (int) $user->legacy_account_id
                                && ($authentication['role'] ?? null) === 'store_owner';

                        if ($sourceMatches) {
                            $request->session()->regenerate();
                            $panelAuthentication->startPanelSession($authentication);

                            return redirect()->to($authentication['url']);
                        }
                    }

                    $managementStoreId = $user->currentStore()?->management_store_id;
                    if ($user->role === 'merchant' && $managementStoreId) {
                        $storeWorkspaceUrl = $panelAuthentication->startStoreWorkspaceSession(
                            $user,
                            (int) $managementStoreId,
                        );

                        if ($storeWorkspaceUrl !== null) {
                            $request->session()->regenerate();

                            return redirect()->to($storeWorkspaceUrl);
                        }
                    }
                } catch (Throwable $exception) {
                    Log::warning('Merchant sign-in could not start the management Store Workspace session.', [
                        'user_id' => $user->id,
                        'exception' => $exception,
                    ]);
                }
            }

            $request->session()->regenerate();

            return redirect()->intended(route('dashboard', absolute: false));
        }

        try {
            $authentication = $panelAuthentication->authenticate(
                trim($request->string('email')->toString()),
                $request->string('password')->toString()
            );
        } catch (Throwable $exception) {
            Log::warning('Shared MotoBook sign-in could not reach the management account store.', [
                'exception' => $exception,
            ]);

            $authentication = null;
        }

        if ($authentication !== null) {
            RateLimiter::clear($request->throttleKey());

            $panel = $authentication['panel'] ?? null;
            if (in_array($panel, ['admin', 'rider'], true)) {
                $panelUser = $panel === 'rider'
                    ? $panelAuthentication->provisionRiderUser(
                        $authentication,
                        $request->string('password')->toString(),
                    )
                    : $panelAuthentication->provisionSuperAdminUser(
                        $authentication,
                        $request->string('password')->toString(),
                    );

                if (! $panelUser) {
                    Log::warning('A shared panel account could not be linked to its Laravel workspace.', [
                        'panel' => $panel,
                        'email' => $request->string('email')->toString(),
                        'legacy_account_id' => $authentication['data']['id'] ?? null,
                    ]);

                    return back()->withInput($request->only('email'))->withErrors([
                        'email' => 'Your account could not be linked to MotoBook. Please contact support.',
                    ]);
                }

                Auth::login($panelUser);
                $request->session()->regenerate();

                $workspaceRoute = match ($panel) {
                    'rider' => $panelUser->status === 'active' ? 'rider.dashboard' : 'rider.onboarding',
                    default => 'admin.dashboard',
                };

                return redirect()->route($workspaceRoute);
            }

            $request->session()->regenerate();
            $panelAuthentication->startPanelSession($authentication);

            return redirect()->to($authentication['url']);
        }

        $request->failAuthentication();
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
