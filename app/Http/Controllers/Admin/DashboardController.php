<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Models\Rider;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::withoutGlobalScopes();
        $today = now()->startOfDay();
        $stats = [
            'revenue_today' => (clone $orders)->where('payment_status', 'paid')->where('created_at', '>=', $today)->sum('total_amount'),
            'revenue_month' => (clone $orders)->where('payment_status', 'paid')->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_amount'),
            'revenue_lifetime' => (clone $orders)->where('payment_status', 'paid')->sum('total_amount'),
            'active_riders' => Rider::withoutGlobalScopes()->whereIn('status', ['online', 'busy'])->count(),
            'riders_on_trip' => Rider::withoutGlobalScopes()->where('status', 'busy')->count(),
            'active_staff' => User::query()->where('role', 'cashier')->where('status', 'active')->count(),
            'open_stores' => Store::withoutGlobalScopes()->where('is_open', true)->count(),
        ];

        $recentOrders = Order::withoutGlobalScopes()
            ->with(['customer:id,name,phone', 'store:id,name', 'rider.user:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $reviews = Review::query()->with(['customer:id,name', 'rider.user:id,name', 'store:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $ratingStats = Review::query()->selectRaw('AVG(rider_rating) as average_rating, COUNT(rider_rating) as review_count')->first();

        $orderVolume = collect(range(6, 0))->map(function (int $daysAgo) use ($orders): array {
            $date = now()->subDays($daysAgo)->startOfDay();

            return [
                'label' => $date->format('M d'),
                'count' => (clone $orders)->whereDate('created_at', $date)->count(),
            ];
        });

        $driver = DB::connection()->getDriverName();
        $hourExpression = $driver === 'sqlite' ? "CAST(strftime('%H', created_at) AS INTEGER)" : 'HOUR(created_at)';
        $peakHours = (clone $orders)->where('status', 'delivered')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw("{$hourExpression} as hour, COUNT(*) as total")
            ->groupBy('hour')->orderBy('hour')->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'reviews' => $reviews,
            'ratingStats' => $ratingStats,
            'orderVolume' => $orderVolume,
            'peakHours' => $peakHours,
        ]);
    }
}
