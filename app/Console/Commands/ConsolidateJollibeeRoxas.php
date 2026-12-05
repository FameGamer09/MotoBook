<?php

namespace App\Console\Commands;

use App\Models\MenuItem;
use App\Models\Store;
use App\Models\User;
use App\Services\ManagementCatalogSync;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class ConsolidateJollibeeRoxas extends Command
{
    protected $signature = 'motobook:consolidate-jollibee-roxas {--apply : Apply the store and account consolidation}';

    protected $description = 'Consolidate duplicate Jollibee records into the Roxas City merchant account';

    /**
     * @var array<int, int>
     */
    private array $managementMenuIdsByLocalItemId = [];

    public function handle(ManagementCatalogSync $catalogSync): int
    {
        try {
            $plan = $this->buildPlan();
        } catch (Throwable $exception) {
            $this->error('Consolidation stopped before changes: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Canonical merchant: merchant@example.com · Jollibee · Roxas City, Capiz');
        $this->line('Management Jollibee store to keep: #1; duplicate Manila store rows to remove: #6, #11, #16.');
        $this->line('Roxas menu items to copy into the Store Workspace: '.$plan['menu_items']->count());
        $this->line('Empty Laravel catalog mirror accounts to remove: '.count($plan['placeholder_user_ids']));
        $this->line('Duplicate logins to deactivate: admin@example.com and jollibee.manager@motobook.com.');
        $this->line('Super Admin login to keep as the single admin: admin@motobook.com.');

        if (! $this->option('apply')) {
            $this->comment('Preview only. Applying will first save a private snapshot of the affected rows.');

            return self::SUCCESS;
        }

        try {
            $backupPath = $this->writePreChangeSnapshot($plan);
            $this->line('Private rollback snapshot: '.$backupPath);
            $this->applyConsolidation($plan);
        } catch (Throwable $exception) {
            $this->error('Consolidation failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        Cache::forget('management_catalog_synced');
        if (! $catalogSync->sync()) {
            $this->error('Database consolidation completed, but the catalog sync needs to be rerun.');

            return self::FAILURE;
        }

        $this->info('Jollibee now has one Roxas City Store Workspace. Duplicate demo logins were disabled.');

        return self::SUCCESS;
    }

    /**
     * @return array{store: object, user: User, local_store: Store, menu_items: Collection<int, MenuItem>, duplicate_ids: array<int>, placeholder_user_ids: array<int>}
     */
    private function buildPlan(): array
    {
        $management = DB::connection('management');
        $store = $management->table('partnership_stores')
            ->where('id', 1)
            ->where('store_name', 'Jollibee')
            ->first();

        if (! $store) {
            throw new RuntimeException('The expected canonical management Jollibee record (#1) was not found.');
        }

        $duplicateIds = [6, 11, 16];
        $duplicateRows = $management->table('partnership_stores')
            ->whereIn('id', $duplicateIds)
            ->where('store_name', 'Jollibee')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (array_values($duplicateRows) !== $duplicateIds) {
            throw new RuntimeException('The expected duplicate management Jollibee records (#6, #11, #16) have changed.');
        }

        $managementTables = [
            'orders', 'complaint_tickets', 'customer_reviews', 'merchant_help_tickets',
            'promo_banners', 'store_promos', 'staff', 'store_menu_items',
        ];
        foreach ($managementTables as $table) {
            if ($management->table($table)->whereIn('store_id', $duplicateIds)->exists()) {
                throw new RuntimeException("The duplicate management records have linked {$table}; review before removing them.");
            }
        }

        $user = User::query()->where('email', 'merchant@example.com')->where('role', 'merchant')->first();
        if (! $user) {
            throw new RuntimeException('The selected Jollibee merchant login was not found in Laravel.');
        }

        if ($user->status !== 'active') {
            throw new RuntimeException('The selected Jollibee merchant login is not active.');
        }

        $localStore = Store::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('slug', 'jollibee-roxas-city')
            ->first();

        if (! $localStore || $localStore->address !== 'Roxas City, Capiz') {
            throw new RuntimeException('The selected Jollibee merchant is no longer linked to the expected Roxas City store.');
        }

        $menuItems = MenuItem::withoutGlobalScopes()
            ->with('category')
            ->where('store_id', $localStore->id)
            ->orderBy('id')
            ->get();

        if ($menuItems->count() !== 17) {
            throw new RuntimeException('Expected 17 Roxas menu items; found '.$menuItems->count().'.');
        }

        if ($menuItems->contains(static fn (MenuItem $item): bool => $item->management_menu_item_id !== null)) {
            throw new RuntimeException('The Roxas catalog already has management links; review before replacing them.');
        }

        $managementMenuTable = $management->table('store_menu_items');
        if (Schema::connection('management')->hasTable('store_menu_item_option_groups')) {
            $hasMenuOptions = $management->table('store_menu_item_option_groups')
                ->join('store_menu_items', 'store_menu_items.id', '=', 'store_menu_item_option_groups.item_id')
                ->where('store_menu_items.store_id', 1)
                ->exists();

            if ($hasMenuOptions) {
                throw new RuntimeException('The current management menu has option groups; review these before replacing its duplicate items.');
            }
        }

        $mirrorStores = Store::withoutGlobalScopes()
            ->whereIn('management_store_id', [1, 6, 11, 16])
            ->orderBy('management_store_id')
            ->get(['id', 'user_id', 'management_store_id']);

        if ($mirrorStores->count() !== 4) {
            throw new RuntimeException('Expected four Laravel catalog mirrors for management store IDs 1, 6, 11, and 16.');
        }

        $mirrorMap = $mirrorStores->mapWithKeys(
            static fn (Store $mirror): array => [(int) $mirror->management_store_id => (int) $mirror->id],
        )->all();
        if ($mirrorMap !== [1 => 6, 6 => 11, 11 => 16, 16 => 21]) {
            throw new RuntimeException('The expected Laravel Jollibee mirror links have changed; review before consolidation.');
        }

        $placeholderUserIds = $mirrorStores->pluck('user_id')->map(static fn ($id): int => (int) $id)->all();
        if (in_array((int) $user->id, $placeholderUserIds, true)) {
            throw new RuntimeException('The chosen merchant account is unexpectedly linked to a placeholder store account.');
        }

        $placeholderUsers = DB::table('users')->whereIn('id', $placeholderUserIds)->get(['id', 'email']);
        if ($placeholderUsers->count() !== 4 || $placeholderUsers->contains(
            static fn (object $placeholder): bool => ! str_starts_with($placeholder->email, 'management-store-')
                || ! str_ends_with($placeholder->email, '@motobook.internal')
        )) {
            throw new RuntimeException('The linked catalog owners are not the expected internal placeholder accounts.');
        }

        $localStoreIds = $mirrorStores->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        foreach ($localStoreIds as $storeId) {
            if (DB::table('orders')->where('store_id', $storeId)->exists()
                || DB::table('reviews')->where('store_id', $storeId)->exists()
                || DB::table('promotions')->where('store_id', $storeId)->exists()
                || DB::table('customer_favorites')->where('store_id', $storeId)->exists()
                || DB::table('customer_carts')->where('store_id', $storeId)->exists()) {
                throw new RuntimeException("Laravel mirror store #{$storeId} has linked customer activity; review before removing it.");
            }
        }

        foreach ($mirrorStores->where('management_store_id', '!=', 1) as $mirror) {
            if (DB::table('menu_categories')->where('store_id', $mirror->id)->exists()
                || DB::table('menu_items')->where('store_id', $mirror->id)->exists()) {
                throw new RuntimeException("Duplicate Laravel mirror store #{$mirror->id} has catalog rows; review before removing it.");
            }
        }

        $mirrorMenuItemIds = DB::table('menu_items')->whereIn('store_id', $localStoreIds)->pluck('id');
        if ($mirrorMenuItemIds->isNotEmpty()
            && DB::table('order_items')->whereIn('menu_item_id', $mirrorMenuItemIds)->exists()) {
            throw new RuntimeException('A duplicate Laravel menu mirror is used by an order; review before removing it.');
        }

        foreach ([
            ['addresses', 'user_id'], ['custom_deliveries', 'user_id'], ['customer_carts', 'user_id'],
            ['customer_favorites', 'user_id'], ['customer_notifications', 'user_id'],
            ['inventory_movements', 'user_id'], ['orders', 'customer_id'], ['orders', 'merchant_id'],
            ['promotion_redemptions', 'user_id'], ['reviews', 'customer_id'], ['transactions', 'user_id'],
            ['wallets', 'user_id'], ['riders', 'user_id'], ['social_accounts', 'user_id'],
        ] as [$table, $column]) {
            if (DB::table($table)->whereIn($column, $placeholderUserIds)->exists()) {
                throw new RuntimeException("A Jollibee placeholder account has linked {$table}; review it before removing the account.");
            }
        }

        if (! DB::table('users')->where('email', 'admin@example.com')->exists()
            || ! DB::table('users')->where('email', 'admin@motobook.com')->exists()
            || ! DB::table('users')->where('email', 'jollibee.manager@motobook.com')->exists()
            || ! $management->table('staff')->where('id', 8)->where('email', 'jollibee.manager@motobook.com')->exists()) {
            throw new RuntimeException('One of the expected duplicate demo logins is missing or has changed.');
        }

        if ($managementMenuTable->where('store_id', 1)->count() !== 51) {
            throw new RuntimeException('The expected duplicate 51-item Manila catalog has changed.');
        }

        return [
            'store' => $store,
            'user' => $user,
            'local_store' => $localStore,
            'menu_items' => $menuItems,
            'duplicate_ids' => $duplicateIds,
            'placeholder_user_ids' => $placeholderUserIds,
        ];
    }

    /**
     * @param  array{store: object, user: User, local_store: Store, menu_items: Collection<int, MenuItem>, duplicate_ids: array<int>, placeholder_user_ids: array<int>}  $plan
     */
    private function applyConsolidation(array $plan): void
    {
        $management = DB::connection('management');

        $management->beginTransaction();
        DB::beginTransaction();

        try {
            $now = now();
            $management->table('store_menu_items')->where('store_id', 1)->delete();

            foreach ($plan['menu_items'] as $menuItem) {
                $this->managementMenuIdsByLocalItemId[$menuItem->id] = (int) $management->table('store_menu_items')->insertGetId([
                    'store_id' => 1,
                    'item_name' => $menuItem->name,
                    'category' => $menuItem->category?->name ?? 'Main',
                    'price' => $menuItem->price,
                    'description' => $menuItem->description,
                    'groups_json' => null,
                    'image_path' => $menuItem->image,
                    'is_available' => $menuItem->is_available,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $management->table('partnership_stores')->where('id', 1)->update([
                'branch_address' => $plan['local_store']->address,
                'contact_phone' => $plan['local_store']->phone,
                'contact_email' => $plan['user']->email,
                'owner_name' => $plan['user']->name,
                'owner_email' => $plan['user']->email,
                'owner_password' => DB::table('users')->where('id', $plan['user']->id)->value('password'),
                'status' => $plan['local_store']->is_open ? 'open' : 'closed',
                'updated_at' => $now,
            ]);

            $management->table('staff')->where('id', 8)->update(['is_active' => 0]);
            $management->table('partnership_stores')->whereIn('id', $plan['duplicate_ids'])->delete();

            $mirrorUserIds = $plan['placeholder_user_ids'];
            $mirrorStoreIds = Store::withoutGlobalScopes()->whereIn('user_id', $mirrorUserIds)->pluck('id');
            Store::withoutGlobalScopes()->whereIn('id', $mirrorStoreIds)->update(['management_store_id' => null]);
            Store::withoutGlobalScopes()->whereKey($plan['local_store']->id)->update(['management_store_id' => 1]);

            User::query()->whereIn('id', $mirrorUserIds)->delete();

            foreach ($this->managementMenuIdsByLocalItemId as $localItemId => $managementMenuId) {
                MenuItem::withoutGlobalScopes()->whereKey($localItemId)->update([
                    'management_menu_item_id' => $managementMenuId,
                ]);
            }

            DB::table('users')->where('email', 'admin@example.com')->update(['status' => 'inactive']);
            DB::table('users')->where('email', 'admin@motobook.com')->update(['role' => 'super_admin']);
            DB::table('users')->where('email', 'jollibee.manager@motobook.com')->update(['status' => 'inactive']);

            $management->commit();
            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();
            $management->rollBack();

            throw $exception;
        }
    }

    /**
     * @param  array{store: object, user: User, local_store: Store, menu_items: Collection<int, MenuItem>, duplicate_ids: array<int>, placeholder_user_ids: array<int>}  $plan
     */
    private function writePreChangeSnapshot(array $plan): string
    {
        $management = DB::connection('management');
        $managementIds = [1, ...$plan['duplicate_ids']];
        $mirrorStoreIds = Store::withoutGlobalScopes()
            ->whereIn('user_id', $plan['placeholder_user_ids'])
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $localStoreIds = array_values(array_unique([$plan['local_store']->id, ...$mirrorStoreIds]));
        $localMenuItemIds = DB::table('menu_items')->whereIn('store_id', $localStoreIds)->pluck('id');
        $localCategoryIds = DB::table('menu_categories')->whereIn('store_id', $localStoreIds)->pluck('id');
        $localUsers = DB::table('users')
            ->whereIn('id', $plan['placeholder_user_ids'])
            ->orWhereIn('email', [
                'admin@example.com',
                'admin@motobook.com',
                'merchant@example.com',
                'jollibee.manager@motobook.com',
            ])
            ->get();
        $localUserIds = $localUsers->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $managementSnapshot = [
            'partnership_stores' => $management->table('partnership_stores')->whereIn('id', $managementIds)->get(),
            'store_menu_items' => $management->table('store_menu_items')->whereIn('store_id', $managementIds)->get(),
            'staff' => $management->table('staff')->where('id', 8)->get(),
        ];
        $localSnapshot = [
            'users' => $localUsers,
            'stores' => DB::table('stores')->whereIn('id', $localStoreIds)->get(),
            'menu_categories' => DB::table('menu_categories')->whereIn('store_id', $localStoreIds)->get(),
            'menu_items' => DB::table('menu_items')->whereIn('store_id', $localStoreIds)->get(),
            'menu_item_option_groups' => DB::table('menu_item_option_groups')->whereIn('menu_item_id', $localMenuItemIds)->get(),
            'menu_item_options' => DB::table('menu_item_options')
                ->whereIn('menu_item_option_group_id', DB::table('menu_item_option_groups')
                    ->select('id')->whereIn('menu_item_id', $localMenuItemIds))
                ->get(),
        ];

        if (count($localUserIds) < count($plan['placeholder_user_ids']) + 4
            || $localCategoryIds->isEmpty()) {
            throw new RuntimeException('The rollback snapshot could not capture all affected accounts and catalog rows.');
        }

        $directory = storage_path('app/private');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('The private snapshot folder could not be created.');
        }

        $path = $directory.'/jollibee-roxas-consolidation-'.now()->format('Ymd-His').'.json';
        $contents = json_encode([
            'created_at' => now()->toIso8601String(),
            'management_database' => $managementSnapshot,
            'laravel_database' => $localSnapshot,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('The private rollback snapshot could not be saved.');
        }

        return $path;
    }
}
