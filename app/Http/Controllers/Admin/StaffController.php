<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $staffQuery = User::query()->where('role', 'cashier');

        if ($search !== '') {
            $staffQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('id', $search);
            });
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $staffQuery->where('status', $status);
        }

        return view('admin.staff.index', [
            'staff' => $staffQuery->latest()->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        User::create([
            ...$request->validated(),
            'role' => 'cashier',
            'status' => 'active',
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()->route('admin.staff.index')->with('status', 'Staff member added.');
    }

    public function updateStatus(Request $request, User $staff): RedirectResponse
    {
        abort_unless($staff->role === 'cashier', 404);
        $validated = $request->validate(['status' => ['required', 'in:active,inactive']]);
        $staff->update(['status' => $validated['status']]);

        return back()->with('status', $validated['status'] === 'active' ? 'Staff account reactivated.' : 'Staff account deactivated.');
    }
}
