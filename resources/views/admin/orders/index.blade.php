@extends('layouts.admin', ['pageCss' => 'admin-dashboard'])
@section('title', 'Orders · MotoBook Super Admin')
@section('page-title', 'Orders & Deliveries')
@section('content')
    @php($tabs = ['all' => 'All', 'pending' => 'Pending', 'placed' => 'Placed', 'preparing' => 'Preparing', 'assigned' => 'Assigned', 'in_transit' => 'In Transit', 'delayed' => 'Delayed', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'])
    <section class="admin-panel mb-4">
        <div class="admin-order-toolbar">
            <nav class="admin-order-tabs" aria-label="Filter orders by status">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.orders.index', array_filter(['status' => $key, 'search' => $search])) }}" @class(['active' => $filter === $key])>{{ $label }} <span>{{ $counts->get($key, 0) }}</span></a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('admin.orders.index') }}" class="flex min-w-[240px] gap-2">
                <input type="hidden" name="status" value="{{ $filter }}">
                <label class="sr-only" for="order-search">Search orders</label>
                <input id="order-search" name="search" value="{{ $search }}" class="input" placeholder="Search order # / customer...">
                <button class="btn-primary" type="submit">Search</button>
            </form>
        </div>
    </section>

    <section class="admin-panel">
        <header class="admin-panel-heading"><div><h2>Order registry</h2><p>{{ $orders->total() }} orders · click Proof for delivery confirmation</p></div></header>
        <div class="overflow-x-auto">
            <table class="ledger min-w-[1120px]">
                <thead><tr><th>Order #</th><th>Store</th><th>Customer</th><th>Status</th><th>Payment</th><th>Rider</th><th>Total</th><th>Created</th><th>Delivered</th><th>Proof</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="font-semibold">{{ $order->order_number }}</td>
                            <td>{{ $order->store?->name ?? '—' }}</td>
                            <td>{{ $order->customer?->name ?? 'Customer' }}<small class="block text-text-dim">{{ $order->customer?->phone }}</small></td>
                            <td><span class="admin-status-dot {{ in_array($order->status, ['delivered', 'completed'] , true) ? 'done' : '' }}"></span>{{ $filter === 'delayed' ? 'Delayed' : str_replace('_', ' ', ucfirst($order->status)) }}</td>
                            <td>{{ strtoupper($order->payment_method) }}<small class="block text-text-dim">{{ ucfirst($order->payment_status) }}</small></td>
                            <td>{{ $order->rider?->user?->name ?? 'Unassigned' }}</td>
                            <td class="whitespace-nowrap font-semibold">₱{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="whitespace-nowrap">{{ $order->created_at?->format('M d, Y h:i A') }}</td>
                            <td class="whitespace-nowrap">{{ $order->delivered_at?->format('M d, Y h:i A') ?? '—' }}</td>
                            <td>@if ($order->delivery?->proof_photo)<a class="admin-proof-link" href="{{ asset('storage/'.$order->delivery->proof_photo) }}" target="_blank" rel="noopener">Proof</a>@else<span class="text-text-dim">—</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="admin-empty">No orders match the selected filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="admin-pagination">{{ $orders->links() }}</div>
    </section>
@endsection
