<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $staffQuery = User::query()
            ->whereIn('users.role', array_keys(User::STAFF_ROLES))
            ->leftJoin('stores as assigned_stores', 'assigned_stores.id', '=', 'users.assigned_store_id')
            ->leftJoin('stores as legacy_stores', 'legacy_stores.management_store_id', '=', 'users.management_store_id')
            ->select(
                'users.*',
                'assigned_stores.name as assigned_store_name',
                'assigned_stores.address as assigned_store_address',
                'legacy_stores.name as legacy_store_name',
                'legacy_stores.address as legacy_store_address',
            );

        if ($search !== '') {
            $staffQuery->where(function ($query) use ($search): void {
                $query->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%")
                    ->orWhere('users.id', $search);
            });
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $staffQuery->where('users.status', $status);
        }

        return view('admin.staff.index', [
            'staff' => $staffQuery->latest('users.created_at')->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'staffRoles' => User::STAFF_ROLES,
            'assignmentRoles' => User::ASSIGNABLE_STAFF_ROLES,
            'stores' => Store::query()
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'address'])
                ->unique(fn (Store $store): string => Str::lower(trim($store->name).'|'.trim($store->address)))
                ->values(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        User::create([
            ...$request->validated(),
            'status' => 'active',
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()->route('admin.staff.index')->with('status', 'Staff member added.');
    }

    public function updateStatus(Request $request, User $staff): RedirectResponse
    {
        abort_unless(in_array($staff->role, array_keys(User::STAFF_ROLES), true), 404);
        $validated = $request->validate(['status' => ['required', 'in:active,inactive']]);
        $staff->update(['status' => $validated['status']]);

        return back()->with('status', $validated['status'] === 'active' ? 'Staff account reactivated.' : 'Staff account deactivated.');
    }
}
