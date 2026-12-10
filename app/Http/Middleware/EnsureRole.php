<?php

namespace App\Http\Middleware;

use App\Services\SharedPanelAuthentication;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function __construct(private SharedPanelAuthentication $panelAuthentication) {}

    /**
     * Usage in routes: ->middleware('role:merchant')
     * or multiple allowed roles: ->middleware('role:merchant,admin')
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles,
    ): Response {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'You do not have access to this section.');
        }

        $isOnboardingRoute = $request->routeIs('merchant.onboarding*', 'rider.onboarding*');
        $isMerchant = in_array($user->role, ['merchant', 'store_manager', 'store_owner'], true);

        if ($isMerchant && ! $user->currentStore()) {
            if ($user->role === 'merchant' && ! $request->routeIs('merchant.onboarding*')) {
                return redirect()->route('merchant.onboarding');
            }

            if ($user->role !== 'merchant') {
                abort(403, 'This account is not linked to a store.');
            }
        }

        if ($user->role === 'rider' && ! $user->riderProfile && ! $request->routeIs('rider.onboarding*')) {
            return redirect()->route('rider.onboarding');
        }

        if ($user->status !== 'active' && ! ($user->status === 'inactive' && $isOnboardingRoute)) {
            auth()->logout();

            return redirect()->route('login')->withErrors('Your account is not active. Contact support.');
        }

        if ($isMerchant && $user->status === 'active') {
            $managementStoreId = $user->currentStore()?->management_store_id;
            if ($managementStoreId) {
                $storeWorkspaceUrl = $this->panelAuthentication->startStoreWorkspaceSession(
                    $user,
                    (int) $managementStoreId,
                );

                if ($storeWorkspaceUrl !== null) {
                    return redirect()->to($storeWorkspaceUrl);
                }
            }
        }

        return $next($request);
    }
}
