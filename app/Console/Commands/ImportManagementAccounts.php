<?php

namespace App\Console\Commands;

use App\Models\Rider;
use App\Models\Store;
use App\Models\User;
use App\Services\ManagementCatalogSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ImportManagementAccounts extends Command
{
    protected $signature = 'motobook:import-management-accounts {--apply : Import accounts into the Laravel database}';

    protected $description = 'Preview or import management, store, and rider logins into Laravel';

    /**
     * @var array<int, array{source: string, id: int, email: string, name: string, password: string, role: string, legacy_role: string, phone: ?string, status: string, management_store_id: ?int, rider?: array<string, mixed>}>
     */
    private array $accounts = [];

    public function handle(ManagementCatalogSync $catalogSync): int
    {
        try {
            $this->accounts = $this->loadAccounts();
        } catch (Throwable $exception) {
            $this->error('Could not read the management account tables: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Found '.$this->countAccounts('super_admin').' super admin, '
            .($this->countAccounts('staff') + $this->countAccounts('store_owner')).' staff/store, and '
            .$this->countAccounts('rider').' rider accounts.');

        if (! $this->option('apply')) {
            $this->comment('Preview only. Run this command with --apply to import accounts.');

            return self::SUCCESS;
        }

        if (! $catalogSync->sync()) {
            $this->error('The store catalog could not be synced, so store accounts were not imported.');

            return self::FAILURE;
        }

        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        DB::transaction(function () use (&$counts): void {
            foreach ($this->accounts as $account) {
                $existing = User::query()
                    ->where('legacy_account_source', $account['source'])
                    ->where('legacy_account_id', $account['id'])
                    ->first();

                if (! $existing) {
                    $emailOwner = User::query()->where('email', $account['email'])->first();
                    if ($emailOwner) {
                        $counts['skipped']++;
                        $this->warn('Skipped an email already used by a Laravel account: '.$account['email']);

                        continue;
                    }
                }

                $localStore = $account['management_store_id']
                    ? Store::withoutGlobalScopes()->where('management_store_id', $account['management_store_id'])->first()
                    : null;

                if ($account['legacy_role'] === 'store_operator' && ! $localStore) {
                    $counts['skipped']++;
                    $this->warn('Skipped a store manager because its store was not synced: '.$account['email']);

                    continue;
                }

                $attributes = [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'phone' => $account['phone'],
                    'password' => $account['password'],
                    'role' => $account['role'],
                    'legacy_role' => $account['legacy_role'],
                    'legacy_account_source' => $account['source'],
                    'legacy_account_id' => $account['id'],
                    'management_store_id' => $account['management_store_id'],
                    'status' => $account['status'],
                ];

                $user = $existing;
                if ($user) {
                    $user->update($attributes);
                    $counts['updated']++;
                } else {
                    $user = User::query()->create($attributes);
                    $counts['created']++;
                }

                if ($account['legacy_role'] === 'store_owner' && $localStore) {
                    $localStore->update(['user_id' => $user->id]);
                }

                if (isset($account['rider'])) {
                    $user->riderProfile()->updateOrCreate([], $account['rider']);
                    $user->wallet()->firstOrCreate([], ['balance' => 0]);
                }
            }
        });

        $this->info("Import finished: {$counts['created']} created, {$counts['updated']} updated, {$counts['skipped']} skipped.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{source: string, id: int, email: string, name: string, password: string, role: string, legacy_role: string, phone: ?string, status: string, management_store_id: ?int, rider?: array<string, mixed>}>
     */
    private function loadAccounts(): array
    {
        $connection = DB::connection('management');
        foreach (['super_admins', 'staff', 'riders', 'partnership_stores'] as $table) {
            if (! Schema::connection('management')->hasTable($table)) {
                throw new \RuntimeException("The management database is missing the {$table} table.");
            }
        }

        $accounts = [];

        foreach ($connection->table('super_admins')->whereNotNull('email')->whereNotNull('password')->orderBy('id')->get() as $row) {
            $accounts[] = $this->account('super_admin', $row->id, $row->email, $row->name, null, $row->password, 'super_admin', 'super_admin');
        }

        foreach ($connection->table('staff')->whereNotNull('email')->whereNotNull('password')->orderBy('id')->get() as $row) {
            $role = (string) ($row->role ?? 'store_operator');
            if ($role === 'inventory_manager') {
                $this->warn('Skipped a legacy inventory-manager account because the role has been retired.');

                continue;
            }

            $mappedRole = match ($role) {
                'super_admin' => 'super_admin',
                'order_approver' => 'ops_manager',
                'support_representative' => 'support',
                'store_operator' => 'store_manager',
                default => 'support',
            };
            $account = $this->account(
                'staff', $row->id, $row->email, $row->full_name, $row->phone, $row->password,
                $mappedRole, $role, (bool) $row->is_active ? 'active' : 'inactive',
                $role === 'store_operator' && $row->store_id ? (int) $row->store_id : null,
            );
            $accounts[] = $account;
        }

        $ownerRows = $connection->table('partnership_stores')
            ->whereNotNull('owner_email')->where('owner_email', '<>', '')
            ->whereNotNull('owner_password')->where('owner_password', '<>', '')
            ->orderBy('id')->get();
        $ownerEmails = [];
        foreach ($ownerRows as $row) {
            $emailKey = Str::lower(trim((string) $row->owner_email));
            if (isset($ownerEmails[$emailKey])) {
                continue;
            }
            $ownerEmails[$emailKey] = true;
            $accounts[] = $this->account(
                'store_owner', $row->id, $row->owner_email, $row->owner_name, $row->contact_phone,
                $row->owner_password, 'store_owner', 'store_owner', 'active', (int) $row->id,
            );
        }

        foreach ($connection->table('riders')->whereNotNull('email')->whereNotNull('password')->orderBy('id')->get() as $row) {
            $riderStatus = strtolower((string) $row->status);
            $dutyStatus = strtolower((string) $row->duty_status);
            $vehicleType = match (strtolower((string) $row->vehicle_type)) {
                'bicycle', 'bike' => 'bicycle',
                'car' => 'car',
                default => 'motorcycle',
            };
            $accounts[] = $this->account(
                'rider', $row->id, $row->email, $row->full_name, $row->phone, $row->password,
                'rider', 'rider', in_array($riderStatus, ['active', 'on_duty'], true) ? 'active' : 'inactive', null,
                [
                    'vehicle_type' => $vehicleType,
                    'plate_number' => $row->vehicle_plate,
                    'license_number' => $row->license_number,
                    'status' => $dutyStatus === 'on_trip' ? 'busy' : (in_array($dutyStatus, ['online', 'idle'], true) ? 'online' : 'offline'),
                    'rating' => $row->avg_rating ?? 0,
                    'total_deliveries' => $row->total_deliveries ?? 0,
                    'is_verified' => in_array($riderStatus, ['active', 'on_duty'], true),
                ],
            );
        }

        return $accounts;
    }

    /**
     * @param  array<string, mixed>|null  $rider
     * @return array{source: string, id: int, email: string, name: string, password: string, role: string, legacy_role: string, phone: ?string, status: string, management_store_id: ?int, rider?: array<string, mixed>}
     */
    private function account(
        string $source,
        int $id,
        string $email,
        ?string $name,
        ?string $phone,
        string $password,
        string $role,
        string $legacyRole,
        string $status = 'active',
        ?int $managementStoreId = null,
        ?array $rider = null,
    ): array {
        $account = [
            'source' => $source,
            'id' => $id,
            'email' => Str::lower(trim($email)),
            'name' => trim((string) $name) ?: 'MotoBook User',
            'password' => $password,
            'role' => $role,
            'legacy_role' => $legacyRole,
            'phone' => $phone,
            'status' => $status,
            'management_store_id' => $managementStoreId,
        ];

        if ($rider !== null) {
            $account['rider'] = $rider;
        }

        return $account;
    }

    private function countAccounts(string $source): int
    {
        return count(array_filter($this->accounts, static fn (array $account): bool => $account['source'] === $source));
    }
}
