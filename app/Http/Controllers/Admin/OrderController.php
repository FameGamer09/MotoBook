<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());
        $delayThreshold = max(1, (int) SystemSetting::get('delay_threshold_minutes', 35));

        $query = Order::withoutGlobalScopes()->with(['customer:id,name,phone', 'store:id,name', 'rider.user:id,name', 'delivery']);
        if ($filter === 'delayed') {
            $query->whereNotIn('status', ['delivered', 'completed', 'cancelled', 'rejected'])
                ->where(function ($delayed) use ($delayThreshold): void {
                    $delayed->where('status', 'delayed')->orWhere('created_at', '<=', now()->subMinutes($delayThreshold));
                });
        } elseif ($filter !== '' && $filter !== 'all') {
            $mappedStatuses = match ($filter) {
                'placed' => ['accepted'],
                'assigned' => ['assigned', 'ready_for_pickup'],
                'in_transit' => ['out_for_delivery'],
                'delivered' => ['delivered', 'completed'],
                'cancelled' => ['cancelled', 'rejected'],
                default => [$filter],
            };
            $query->whereIn('status', $mappedStatuses);
        }

        if ($search !== '') {
            $query->where(function ($matching) use ($search): void {
                $matching->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('store', fn ($store) => $store->where('name', 'like', "%{$search}%"));
            });
        }

        $counts = Order::withoutGlobalScopes()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts['all'] = $counts->sum();
        $counts['placed'] = $counts->get('accepted', 0);
        $counts['assigned'] = $counts->get('assigned', 0) + $counts->get('ready_for_pickup', 0);
        $counts['in_transit'] = $counts->get('out_for_delivery', 0);
        $counts['delivered'] = $counts->get('delivered', 0) + $counts->get('completed', 0);
        $counts['cancelled'] = $counts->get('cancelled', 0) + $counts->get('rejected', 0);
        $counts['delayed'] = Order::withoutGlobalScopes()->whereNotIn('status', ['delivered', 'completed', 'cancelled', 'rejected'])
            ->where(function ($delayed) use ($delayThreshold): void {
                $delayed->where('status', 'delayed')->orWhere('created_at', '<=', now()->subMinutes($delayThreshold));
            })->count();

        return view('admin.orders.index', [
            'orders' => $query->latest()->paginate(20)->withQueryString(),
            'filter' => $filter ?: 'all',
            'search' => $search,
            'counts' => $counts,
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $lockedOrder = Order::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancel_reason' => $validated['reason'],
                'cancelled_at' => now(),
            ]);
        });

        return back()->with('status', "Order {$order->order_number} was cancelled.");
    }
}
