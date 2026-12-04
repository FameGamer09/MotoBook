<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRiderRequest;
use App\Models\Rider;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $query = Rider::withoutGlobalScopes()
            ->with('user')
            ->orderBy('is_verified')
            ->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($riders) use ($search): void {
                $riders->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('license_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        if ($status === 'verified') {
            $query->where('is_verified', true);
        } elseif ($status === 'pending') {
            $query->where('is_verified', false);
        } elseif (in_array($status, ['online', 'busy', 'offline'], true)) {
            $query->where('status', $status);
        }

        return view('admin.riders.index', [
            'riders' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(StoreRiderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'rider',
                'status' => 'active',
            ]);

            Rider::create([
                'user_id' => $user->id,
                'vehicle_type' => $validated['vehicle_type'],
                'plate_number' => $validated['plate_number'] ?? null,
                'license_number' => $validated['license_number'] ?? null,
                'status' => 'offline',
                'is_verified' => false,
            ]);
        });

        return redirect()->route('admin.riders.index')->with('status', 'Rider added. Complete verification before dispatching orders.');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Rider name', 'Email', 'Phone', 'Vehicle', 'Plate', 'Status', 'Verification', 'Deliveries', 'Rating']);

            Rider::withoutGlobalScopes()->with('user')->orderBy('id')->chunk(200, function ($riders) use ($output): void {
                foreach ($riders as $rider) {
                    fputcsv($output, [
                        $rider->user?->name,
                        $rider->user?->email,
                        $rider->user?->phone,
                        $rider->vehicle_type,
                        $rider->plate_number,
                        $rider->status,
                        $rider->is_verified ? 'verified' : 'pending',
                        $rider->total_deliveries,
                        $rider->rating,
                    ]);
                }
            });

            fclose($output);
        }, 'motobook-riders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Rider $rider)
    {
        $rider->loadMissing('user');

        return view('admin.riders.show', ['rider' => $rider]);
    }

    public function verify(Rider $rider)
    {
        DB::transaction(function () use ($rider): void {
            $rider->update(['is_verified' => true]);
            $rider->user()->where('status', 'inactive')->update(['status' => 'active']);
        });

        return back()->with('status', "{$rider->user->name} has been verified and activated.");
    }

    public function unverify(Rider $rider)
    {
        $rider->update(['is_verified' => false]);

        return back()->with('status', "{$rider->user->name} verification revoked.");
    }

    public function ban(Rider $rider)
    {
        DB::transaction(function () use ($rider): void {
            $rider->user->update(['status' => 'banned']);
            $rider->update(['status' => 'offline']);
        });

        return back()->with('status', "{$rider->user->name}'s account has been banned.");
    }

    public function activate(Rider $rider)
    {
        $rider->user->update(['status' => 'active']);

        return back()->with('status', "{$rider->user->name}'s account has been reactivated.");
    }

    public function license(Rider $rider): StreamedResponse
    {
        abort_unless($rider->license_photo && Storage::disk('local')->exists($rider->license_photo), 404);

        return Storage::disk('local')->download($rider->license_photo);
    }
}
