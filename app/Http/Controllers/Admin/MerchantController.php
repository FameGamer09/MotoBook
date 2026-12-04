<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePartnershipRequest;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MerchantController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $query = Store::withoutGlobalScopes()
            ->with('owner')
            ->withCount('orders')
            ->orderBy('is_verified')
            ->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($stores) use ($search): void {
                $stores->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($status === 'open') {
            $query->where('is_open', true);
        } elseif ($status === 'paused') {
            $query->where('is_open', false);
        }

        return view('admin.merchants.index', [
            'stores' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(StorePartnershipRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $permit = $validated['business_permit'] ?? null;
        unset($validated['business_permit']);
        $permitPath = $permit?->store('store-permits', 'public');

        try {
            DB::transaction(function () use ($validated, $permitPath): void {
                $owner = User::create([
                    'name' => $validated['owner_name'],
                    'email' => $validated['owner_email'],
                    'phone' => $validated['contact_phone'] ?? null,
                    'password' => Hash::make($validated['owner_password']),
                    'role' => 'merchant',
                    'status' => 'inactive',
                ]);

                Store::create([
                    'user_id' => $owner->id,
                    'name' => $validated['store_name'],
                    'slug' => Str::slug($validated['store_name']).'-'.Str::lower(Str::random(6)),
                    'category' => $validated['category'],
                    'address' => $validated['branch_address'],
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'phone' => $validated['contact_phone'] ?? null,
                    'contact_email' => $validated['contact_email'] ?? null,
                    'tax_id' => $validated['tax_id'] ?? null,
                    'business_permit_path' => $permitPath,
                    'opening_hours' => isset($validated['operating_hours']) ? ['daily' => $validated['operating_hours']] : null,
                    'commission_rate' => $validated['commission_rate'],
                    'is_open' => true,
                    'is_verified' => false,
                ]);
            });
        } catch (Throwable $exception) {
            if ($permitPath) {
                Storage::disk('public')->delete($permitPath);
            }

            throw $exception;
        }

        return redirect()->route('admin.merchants.index')->with('status', 'Partnership store added. Verify it after reviewing the owner account.');
    }

    public function show(Store $store)
    {
        $store->loadMissing('owner', 'menuItems');

        return view('admin.merchants.show', ['store' => $store]);
    }

    public function verify(Store $store)
    {
        DB::transaction(function () use ($store): void {
            $store->update(['is_verified' => true]);
            $store->owner()->where('status', 'inactive')->update(['status' => 'active']);
        });

        return back()->with('status', "{$store->name} has been verified and its owner activated.");
    }

    public function unverify(Store $store)
    {
        $store->update(['is_verified' => false]);

        return back()->with('status', "{$store->name} verification revoked.");
    }

    public function ban(Store $store)
    {
        DB::transaction(function () use ($store): void {
            $store->owner->update(['status' => 'banned']);
            $store->update(['is_open' => false]);
        });

        return back()->with('status', "{$store->name}'s account has been banned.");
    }

    public function activate(Store $store)
    {
        $store->owner->update(['status' => 'active']);

        return back()->with('status', "{$store->name}'s account has been reactivated.");
    }

    public function availability(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate(['is_open' => ['required', 'boolean']]);
        $store->update(['is_open' => $validated['is_open']]);

        return back()->with('status', $store->name.($store->is_open ? ' is open.' : ' is paused.'));
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Store name', 'Owner', 'Category', 'Address', 'Status', 'Commission rate', 'Total orders']);

            Store::withoutGlobalScopes()->with('owner')->withCount('orders')->orderBy('id')->chunk(200, function ($stores) use ($output): void {
                foreach ($stores as $store) {
                    fputcsv($output, [
                        $store->name,
                        $store->owner?->name,
                        $store->category,
                        $store->address,
                        $store->is_open ? 'open' : 'paused',
                        $store->commission_rate,
                        $store->orders_count,
                    ]);
                }
            });

            fclose($output);
        }, 'motobook-partnership-stores.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
