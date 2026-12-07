<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SharedPanelAuthentication
{
    /**
     * Authenticate an account stored in the shared management database.
     *
     * @return array{ok: true, panel: string, role: string, url: string, data: array<string, mixed>}|null
     */
    public function authenticate(string $identifier, string $password): ?array
    {
        require_once base_path('admin/includes/sso.php');

        $applicationPath = parse_url((string) config('app.url'), PHP_URL_PATH);
        $baseUrl = is_string($applicationPath) ? rtrim($applicationPath, '/') : '';
        $authentication = ssoAuthenticate(
            DB::connection('management')->getPdo(),
            $identifier,
            $password,
            $baseUrl
        );

        return ($authentication['ok'] ?? false) ? $authentication : null;
    }

    /**
     * Start the session used by the authenticated legacy panel.
     *
     * @param  array{panel: string, role: string, data: array<string, mixed>}  $authentication
     */
    public function startPanelSession(array $authentication): void
    {
        require_once base_path('admin/includes/sso.php');

        ssoSeedPanelSession($authentication);
    }

    /**
     * Link a successfully authenticated legacy rider to the Laravel rider dashboard.
     *
     * @param  array{panel: string, data: array<string, mixed>}  $authentication
     */
    public function provisionRiderUser(array $authentication, string $password): ?User
    {
        if (($authentication['panel'] ?? null) !== 'rider' || $password === '') {
            return null;
        }

        $legacyRiderId = filter_var($authentication['data']['id'] ?? null, FILTER_VALIDATE_INT);
        if ($legacyRiderId === false || $legacyRiderId === null) {
            return null;
        }

        $legacyRider = DB::connection('management')->table('riders')->where('id', $legacyRiderId)->first();
        if (! $legacyRider) {
            return null;
        }

        $email = Str::lower(trim((string) ($legacyRider->email ?? '')));
        if ($email === '') {
            return null;
        }

        return DB::transaction(function () use ($legacyRider, $legacyRiderId, $email, $password): ?User {
            $user = User::query()
                ->where('legacy_account_source', 'rider')
                ->where('legacy_account_id', $legacyRiderId)
                ->first();
            $emailOwner = User::query()->where('email', $email)->first();

            if ($user && $emailOwner && $emailOwner->isNot($user)) {
                return null;
            }

            if (! $user) {
                if ($emailOwner && (! $emailOwner->isRider()
                    || ($emailOwner->legacy_account_source !== null
                        && ($emailOwner->legacy_account_source !== 'rider'
                            || (int) $emailOwner->legacy_account_id !== $legacyRiderId)))) {
                    return null;
                }

                $user = $emailOwner ?? new User;
            }

            if ($user->exists && ! $user->isRider()) {
                return null;
            }

            $riderStatus = strtolower((string) ($legacyRider->status ?? ''));
            $dutyStatus = strtolower((string) ($legacyRider->duty_status ?? ''));
            $vehicleType = match (strtolower((string) ($legacyRider->vehicle_type ?? ''))) {
                'bicycle', 'bike' => 'bicycle',
                'car' => 'car',
                default => 'motorcycle',
            };
            $isActive = in_array($riderStatus, ['active', 'on_duty'], true);

            $user->fill([
                'name' => trim((string) ($legacyRider->full_name ?? '')) ?: 'MotoBook Rider',
                'email' => $email,
                'phone' => $legacyRider->phone ?? null,
                'password' => $password,
                'role' => 'rider',
                'legacy_role' => 'rider',
                'legacy_account_source' => 'rider',
                'legacy_account_id' => $legacyRiderId,
                'status' => $isActive ? 'active' : 'inactive',
            ]);
            $user->save();

            $user->riderProfile()->updateOrCreate([], [
                'vehicle_type' => $vehicleType,
                'plate_number' => $legacyRider->vehicle_plate ?? null,
                'license_number' => $legacyRider->license_number ?? null,
                'status' => $dutyStatus === 'on_trip'
                    ? 'busy'
                    : (in_array($dutyStatus, ['online', 'idle'], true) ? 'online' : 'offline'),
                'rating' => $legacyRider->avg_rating ?? 0,
                'total_deliveries' => $legacyRider->total_deliveries ?? 0,
                'is_verified' => $isActive,
            ]);
            $user->wallet()->firstOrCreate([], ['balance' => 0]);

            return $user;
        });
    }

    /**
     * Link a successfully authenticated legacy super admin to Laravel.
     *
     * @param  array{panel: string, data: array<string, mixed>}  $authentication
     */
    public function provisionSuperAdminUser(array $authentication, string $password): ?User
    {
        if (($authentication['panel'] ?? null) !== 'admin' || $password === '') {
            return null;
        }

        $legacyAdminId = filter_var($authentication['data']['id'] ?? null, FILTER_VALIDATE_INT);
        if ($legacyAdminId === false || $legacyAdminId === null) {
            return null;
        }

        $legacyAdmin = DB::connection('management')->table('super_admins')->where('id', $legacyAdminId)->first();
        if (! $legacyAdmin) {
            return null;
        }

        $email = Str::lower(trim((string) ($legacyAdmin->email ?? '')));
        if ($email === '') {
            return null;
        }

        return DB::transaction(function () use ($legacyAdmin, $legacyAdminId, $email, $password): ?User {
            $user = User::query()
                ->where('legacy_account_source', 'super_admin')
                ->where('legacy_account_id', $legacyAdminId)
                ->first();
            $emailOwner = User::query()->where('email', $email)->first();

            if ($user && $emailOwner && $emailOwner->isNot($user)) {
                return null;
            }

            if (! $user) {
                if ($emailOwner && (! $emailOwner->isAdmin()
                    || ($emailOwner->legacy_account_source !== null
                        && ($emailOwner->legacy_account_source !== 'super_admin'
                            || (int) $emailOwner->legacy_account_id !== $legacyAdminId)))) {
                    return null;
                }

                $user = $emailOwner ?? new User;
            }

            if ($user->exists && ! $user->isAdmin()) {
                return null;
            }

            $user->fill([
                'name' => trim((string) ($legacyAdmin->name ?? '')) ?: 'MotoBook Super Admin',
                'email' => $email,
                'password' => $password,
                'role' => 'super_admin',
                'legacy_role' => 'super_admin',
                'legacy_account_source' => 'super_admin',
                'legacy_account_id' => $legacyAdminId,
                'status' => 'active',
            ]);
            $user->save();

            return $user;
        });
    }

    /**
     * Start the legacy Store Workspace session for a Laravel merchant linked to a management store.
     */
    public function startStoreWorkspaceSession(User $user, int $managementStoreId): ?string
    {
        $store = DB::connection('management')->table('partnership_stores')
            ->where('id', $managementStoreId)
            ->first(['store_name']);

        if (! $store) {
            return null;
        }

        require_once base_path('admin/includes/sso.php');

        ssoSeedPanelSession([
            'panel' => 'management',
            'role' => 'store_owner',
            'data' => [
                'id' => $managementStoreId,
                'name' => $user->name,
                'email' => $user->email,
                'store_id' => $managementStoreId,
                'store_name' => $store->store_name,
                'staff_type' => 'store_owner',
                'role' => 'store_manager',
            ],
        ]);

        $applicationPath = parse_url((string) config('app.url'), PHP_URL_PATH);
        $baseUrl = is_string($applicationPath) ? rtrim($applicationPath, '/') : '';

        return $baseUrl.'/A-management/menu.php';
    }
}
