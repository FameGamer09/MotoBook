@extends('layouts.admin', ['pageCss' => 'admin-dashboard'])
@section('title', 'Remittance · MotoBook Super Admin')
@section('page-title', 'Remittance')
@section('content')
    <section class="admin-panel mb-5">
        <header class="admin-panel-heading"><div><h2>Rider daily income &amp; collection ledger</h2><p>Cash collected reflects completed COD orders marked paid.</p></div><div class="flex gap-2"><a class="admin-signout" href="{{ route('admin.remittance.export', ['type' => 'collections', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'rider_id' => $riderId]) }}">Export CSV</a><a class="admin-signout" href="{{ route('admin.remittance.pdf', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'rider_id' => $riderId]) }}" target="_blank" rel="noopener">Export PDF</a></div></header>
        <div class="admin-panel-body">
            <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
                <label class="admin-field">Date from<input type="date" name="date_from" value="{{ $dateFrom }}" class="input"></label>
                <label class="admin-field">Date to<input type="date" name="date_to" value="{{ $dateTo }}" class="input"></label>
                <label class="admin-field min-w-48">Rider<select name="rider_id" class="select"><option value="0">All riders</option>@foreach ($riders as $rider)<option value="{{ $rider->id }}" @selected($riderId === $rider->id)>{{ $rider->user?->name ?? 'Rider #'.$rider->id }}</option>@endforeach</select></label>
                <button class="btn-primary" type="submit">Filter</button>
            </form>
            <div class="overflow-x-auto">
                <table class="ledger min-w-[900px]"><thead><tr><th>Rider name</th><th>Date</th><th>Orders completed</th><th>Total collected cash</th><th>Commission earned</th><th>Remittance status</th><th>Action</th></tr></thead><tbody>
                    @forelse ($collections as $row)
                        <tr>
                            <td class="font-semibold">{{ $row->rider_name }}<small class="block text-text-dim">RDR-{{ str_pad((string) $row->rider_id, 3, '0', STR_PAD_LEFT) }}</small></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($row->collection_date)->format('M d, Y') }}</td>
                            <td>{{ $row->orders_completed }}</td>
                            <td>₱{{ number_format((float) $row->total_collected, 2) }}</td>
                            <td>₱{{ number_format((float) $row->commission_earned, 2) }}</td>
                            <td><span class="admin-state-pill {{ $row->remittance?->status === 'remitted' ? 'ok' : '' }}">{{ ucfirst($row->remittance?->status ?? 'pending') }}</span></td>
                            <td>@if ($row->remittance?->status !== 'remitted')<form method="POST" action="{{ route('admin.remittance.audit', $row->rider_id) }}">@csrf<input type="hidden" name="collection_date" value="{{ $row->collection_date }}"><button class="admin-proof-link" type="submit">Final audit / remit</button></form>@else<small class="text-text-dim">Remitted {{ $row->remittance->remitted_at?->format('M d, Y h:i A') }}</small>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No collection records found for this date range.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
        </div>
    </section>

    <section class="admin-panel">
        <header class="admin-panel-heading"><div><h2>Digital payment logs</h2><p>Recorded digital payments for the selected period.</p></div><a class="admin-signout" href="{{ route('admin.remittance.export', ['type' => 'payments', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'rider_id' => $riderId]) }}">Export CSV</a></header>
        <div class="admin-panel-body">
            <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
                <input type="hidden" name="date_from" value="{{ $dateFrom }}"><input type="hidden" name="date_to" value="{{ $dateTo }}"><input type="hidden" name="rider_id" value="{{ $riderId }}">
                <label class="admin-field min-w-48">Payment method<select name="payment_method" class="select"><option value="">All methods</option><option value="gcash" @selected($paymentMethod === 'gcash')>GCash</option><option value="wallet" @selected($paymentMethod === 'wallet')>Wallet</option><option value="card" @selected($paymentMethod === 'card')>Card</option></select></label>
                <button class="btn-primary" type="submit">Filter</button>
            </form>
            <div class="overflow-x-auto">
                <table class="ledger min-w-[850px]"><thead><tr><th>Order #</th><th>Rider</th><th>Method</th><th>Amount</th><th>Reference</th><th>Status</th><th>Processed at</th></tr></thead><tbody>
                    @forelse ($payments as $payment)
                        <tr><td>{{ $payment->order?->order_number ?? '—' }}</td><td>{{ $payment->order?->rider?->user?->name ?? '—' }}</td><td>{{ strtoupper($payment->method) }}</td><td>₱{{ number_format((float) $payment->amount, 2) }}</td><td>{{ $payment->transaction_ref ?: '—' }}</td><td>{{ ucfirst($payment->status) }}</td><td>{{ ($payment->paid_at ?? $payment->created_at)?->format('M d, Y h:i A') }}</td></tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No digital payments found.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
            <div class="admin-pagination">{{ $payments->links() }}</div>
        </div>
    </section>
@endsection
