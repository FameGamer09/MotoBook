<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function notifications(): JsonResponse
    {
        $lowStockQuery = Product::query()
            ->whereRaw('quantity <= low_stock_threshold')
            ->where('is_active', true);
        $lowStockCount = (clone $lowStockQuery)->count();
        $lowStockProducts = (clone $lowStockQuery)
            ->orderBy('quantity')
            ->limit(5)
            ->get(['id', 'name', 'quantity', 'low_stock_threshold']);

        $notifications = $lowStockProducts->map(fn (Product $product): array => [
            'id' => 'low-stock-'.$product->id,
            'title' => $product->name.' is low on stock',
            'message' => "{$product->quantity} left · threshold {$product->low_stock_threshold}",
            'url' => route('products.edit', $product),
            'kind' => 'warning',
        ])->all();

        $recentMovements = InventoryMovement::query()
            ->with('product:id,name')
            ->latest()
            ->limit(5)
            ->get();

        foreach ($recentMovements as $movement) {
            if (! $movement->product) {
                continue;
            }

            $notifications[] = [
                'id' => 'stock-movement-'.$movement->id,
                'title' => 'Stock updated: '.$movement->product->name,
                'message' => ucfirst(str_replace('_', ' ', $movement->type))." · stock now {$movement->new_quantity}",
                'url' => route('products.show', $movement->product),
                'kind' => 'activity',
            ];
        }

        return response()->json([
            'low_stock_count' => $lowStockCount,
            'notifications' => $notifications,
        ]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isCustomer()) {
            return redirect()->route('customer.restaurants');
        }

        if ($user->isMerchant()) {
            return redirect()->route($user->currentStore() ? 'merchant.dashboard' : 'merchant.onboarding');
        }

        if ($user->isRider()) {
            return redirect()->route($user->riderProfile ? 'rider.dashboard' : 'rider.onboarding');
        }

        if ($user->isAdmin() || $user->role === 'ops_manager') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'inventory_manager') {
            return redirect()->route('products.index');
        }

        if ($user->role === 'support') {
            return redirect()->route('admin.support.index');
        }

        $period = $request->get('period', 'today');

        $query = Transaction::query();

        // Filter by period
        switch ($period) {
            case 'today':
                $query->whereDate('created_at', today());
                break;
            case 'week':
                $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
                break;
            case 'month':
                $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
                break;
            case 'year':
                $query->whereYear('created_at', now()->year);
                break;
        }

        // Sales stats
        $salesData = (clone $query)->where('status', 'completed')
            ->selectRaw('COUNT(*) as total_transactions, SUM(total) as total_sales, AVG(total) as avg_transaction')
            ->first();

        $totalRevenue = $salesData->total_sales ?? 0;
        $totalTransactions = $salesData->total_transactions ?? 0;
        $avgTransaction = $salesData->avg_transaction ?? 0;

        // Low stock products
        $lowStockProducts = Product::with('category')
            ->whereRaw('quantity <= low_stock_threshold')
            ->where('is_active', true)
            ->limit(5)
            ->get();

        // Top selling products (from transactions)
        $topProducts = DB::table('transaction_items')
            ->join('products', 'transaction_items.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transactions.status', 'completed')
            ->where('transactions.created_at', '>=', now()->subDays(30))
            ->selectRaw('products.id, products.name, SUM(transaction_items.quantity) as total_sold, SUM(transaction_items.subtotal) as revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        // Recent transactions
        $recentTransactions = Transaction::with('user')
            ->where('status', 'completed')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // Daily sales for chart (last 7 days)
        $dailySales = Transaction::where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as transactions, SUM(total) as sales')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Category distribution
        $categoryDistribution = Category::withCount('products')
            ->withSum('products', 'quantity')
            ->get();

        return view('dashboard', compact(
            'totalRevenue',
            'totalTransactions',
            'avgTransaction',
            'lowStockProducts',
            'topProducts',
            'recentTransactions',
            'dailySales',
            'categoryDistribution',
            'period'
        ));
    }
}
