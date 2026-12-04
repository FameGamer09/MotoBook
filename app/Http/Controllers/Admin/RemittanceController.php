<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Rider;
use App\Models\RiderDailyRemittance;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RemittanceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'rider_id' => ['nullable', 'integer', 'exists:riders,id'],
            'payment_method' => ['nullable', 'in:gcash,wallet,card'],
        ]);
        $dateFrom = $filters['date_from'] ?? today()->toDateString();
        $dateTo = $filters['date_to'] ?? today()->toDateString();
        $riderId = (int) ($filters['rider_id'] ?? 0);

        $collections = $this->collectionQuery($dateFrom, $dateTo, $riderId)->get();
        $remittances = RiderDailyRemittance::query()->whereBetween('collection_date', [$dateFrom, $dateTo])
            ->when($riderId > 0, fn ($query) => $query->where('rider_id', $riderId))
            ->get()->keyBy(fn (RiderDailyRemittance $row): string => $row->rider_id.'|'.$row->collection_date->toDateString());

        foreach ($collections as $collection) {
            $collection->remittance = $remittances->get($collection->rider_id.'|'.$collection->collection_date);
        }

        $payments = Payment::query()->with(['order:id,order_number,rider_id', 'order.rider.user:id,name'])
            ->whereIn('method', ['gcash', 'wallet', 'card'])
            ->whereBetween(DB::raw('DATE(COALESCE(paid_at, created_at))'), [$dateFrom, $dateTo])
            ->when($riderId > 0, fn ($query) => $query->whereHas('order', fn ($order) => $order->where('rider_id', $riderId)))
            ->when(! empty($filters['payment_method']), fn ($query) => $query->where('method', $filters['payment_method']))
            ->latest('created_at')->paginate(20, ['*'], 'payments_page')->withQueryString();

        return view('admin.remittance.index', [
            'collections' => $collections,
            'payments' => $payments,
            'riders' => Rider::withoutGlobalScopes()->with('user:id,name')->orderBy('id')->get(),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'riderId' => $riderId,
            'paymentMethod' => $filters['payment_method'] ?? '',
        ]);
    }

    public function audit(Request $request, Rider $rider): RedirectResponse
    {
        $validated = $request->validate(['collection_date' => ['required', 'date']]);
        $collectionDate = $validated['collection_date'];
        $totals = $this->collectionQuery($collectionDate, $collectionDate, (int) $rider->id)->first();
        abort_unless($totals, 404);

        DB::transaction(function () use ($rider, $collectionDate, $totals): void {
            $remittance = RiderDailyRemittance::query()
                ->where('rider_id', $rider->id)
                ->whereDate('collection_date', $collectionDate)
                ->lockForUpdate()
                ->first();

            if ($remittance?->status === 'remitted') {
                return;
            }

            RiderDailyRemittance::updateOrCreate(
                ['rider_id' => $rider->id, 'collection_date' => $collectionDate],
                [
                    'orders_completed' => $totals->orders_completed,
                    'total_collected' => $totals->total_collected,
                    'commission_earned' => $totals->commission_earned,
                    'status' => 'remitted',
                    'remitted_by' => auth()->id(),
                    'remitted_at' => now(),
                ],
            );
        });

        return back()->with('status', 'Daily rider remittance audited and recorded.');
    }

    public function exportPdf(Request $request): View
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'rider_id' => ['nullable', 'integer', 'exists:riders,id'],
        ]);
        $dateFrom = $filters['date_from'] ?? today()->toDateString();
        $dateTo = $filters['date_to'] ?? today()->toDateString();
        $riderId = (int) ($filters['rider_id'] ?? 0);
        $collections = $this->collectionQuery($dateFrom, $dateTo, $riderId)->get();
        $remittances = RiderDailyRemittance::query()->whereBetween('collection_date', [$dateFrom, $dateTo])
            ->when($riderId > 0, fn ($query) => $query->where('rider_id', $riderId))
            ->get()->keyBy(fn (RiderDailyRemittance $row): string => $row->rider_id.'|'.$row->collection_date->toDateString());

        return view('admin.remittance.collections-pdf', compact('collections', 'remittances', 'dateFrom', 'dateTo'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'type' => ['required', 'in:collections,payments'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'rider_id' => ['nullable', 'integer', 'exists:riders,id'],
        ]);
        $dateFrom = $filters['date_from'] ?? today()->toDateString();
        $dateTo = $filters['date_to'] ?? today()->toDateString();
        $riderId = (int) ($filters['rider_id'] ?? 0);

        return response()->streamDownload(function () use ($filters, $dateFrom, $dateTo, $riderId): void {
            $output = fopen('php://output', 'w');
            if ($filters['type'] === 'collections') {
                fputcsv($output, ['Rider', 'Rider ID', 'Date', 'Orders completed', 'Cash collected', 'Commission earned', 'Remittance status']);
                foreach ($this->collectionQuery($dateFrom, $dateTo, $riderId)->get() as $row) {
                    $status = RiderDailyRemittance::query()->where('rider_id', $row->rider_id)->whereDate('collection_date', $row->collection_date)->value('status') ?? 'pending';
                    fputcsv($output, [$row->rider_name, $row->rider_id, $row->collection_date, $row->orders_completed, $row->total_collected, $row->commission_earned, $status]);
                }
            } else {
                fputcsv($output, ['Order number', 'Rider', 'Method', 'Amount', 'Reference', 'Status', 'Processed at']);
                $payments = Payment::query()->with(['order:id,order_number,rider_id', 'order.rider.user:id,name'])
                    ->whereIn('method', ['gcash', 'wallet', 'card'])
                    ->whereBetween(DB::raw('DATE(COALESCE(paid_at, created_at))'), [$dateFrom, $dateTo])
                    ->when($riderId > 0, fn ($query) => $query->whereHas('order', fn ($order) => $order->where('rider_id', $riderId)))
                    ->orderBy('created_at')->get();
                foreach ($payments as $payment) {
                    fputcsv($output, [$payment->order?->order_number, $payment->order?->rider?->user?->name, $payment->method, $payment->amount, $payment->transaction_ref, $payment->status, $payment->paid_at?->toDateTimeString() ?? $payment->created_at?->toDateTimeString()]);
                }
            }
            fclose($output);
        }, 'motobook-'.$filters['type'].'-'.$dateFrom.'-to-'.$dateTo.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function collectionQuery(string $dateFrom, string $dateTo, int $riderId): Builder
    {
        $deliveryTable = (new Delivery)->getTable();
        $orderTable = (new Order)->getTable();
        $riderTable = (new Rider)->getTable();
        $userTable = (new User)->getTable();

        return DB::table($deliveryTable.' as deliveries')
            ->join($orderTable.' as orders', 'orders.id', '=', 'deliveries.order_id')
            ->join($riderTable.' as riders', 'riders.id', '=', 'deliveries.rider_id')
            ->join($userTable.' as users', 'users.id', '=', 'riders.user_id')
            ->where('deliveries.status', 'delivered')
            ->whereBetween(DB::raw('DATE(deliveries.delivered_at)'), [$dateFrom, $dateTo])
            ->when($riderId > 0, fn ($query) => $query->where('deliveries.rider_id', $riderId))
            ->selectRaw("deliveries.rider_id, DATE(deliveries.delivered_at) as collection_date, users.name as rider_name, COUNT(*) as orders_completed, SUM(CASE WHEN orders.payment_method = 'cod' AND orders.payment_status = 'paid' THEN orders.total_amount ELSE 0 END) as total_collected, SUM(deliveries.total_earning) as commission_earned")
            ->groupBy('deliveries.rider_id', 'collection_date', 'users.name')
            ->orderByDesc('collection_date');
    }
}
