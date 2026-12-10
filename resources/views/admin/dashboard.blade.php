@extends('layouts.admin', ['pageCss' => 'admin-dashboard'])
@section('title', 'Dashboard · MotoBook Super Admin')
@section('page-title', 'Dashboard')
@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <article class="admin-stat-card"><p>Total revenue (today)</p><strong>₱{{ number_format($stats['revenue_today'], 2) }}</strong><small>Updated from paid orders</small></article>
        <article class="admin-stat-card"><p>Monthly revenue</p><strong>₱{{ number_format($stats['revenue_month'], 2) }}</strong><small>Lifetime: ₱{{ number_format($stats['revenue_lifetime'], 2) }}</small></article>
        <article class="admin-stat-card"><p>Active riders</p><strong>{{ number_format($stats['active_riders']) }}</strong><small>{{ $stats['riders_on_trip'] }} on trip · {{ max(0, $stats['active_riders'] - $stats['riders_on_trip']) }} idle</small></article>
        <article class="admin-stat-card"><p>Active staff</p><strong>{{ number_format($stats['active_staff']) }}</strong><small>Currently active cashier accounts</small></article>
        <article class="admin-stat-card"><p>Partnership stores open</p><strong>{{ number_format($stats['open_stores']) }}</strong><small>Operating on network</small></article>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-2">
        <section class="admin-panel">
            <header class="admin-panel-heading"><h2>Platform rider satisfaction</h2><span class="admin-pill">{{ number_format((int) $ratingStats->review_count) }} reviews</span></header>
            <div class="admin-panel-body">
                <div class="admin-rating-summary">
                    <strong>{{ number_format((float) ($ratingStats->average_rating ?? 0), 1) }} <span>/ 5.0</span></strong>
                    <div class="admin-stars" aria-label="Average rating {{ number_format((float) ($ratingStats->average_rating ?? 0), 1) }} out of 5">★ ★ ★ ★ ★</div>
                    <p>Based on {{ number_format((int) $ratingStats->review_count) }} rider reviews platform-wide</p>
                </div>
                <h3 class="admin-subheading">Recent feedback</h3>
                <div class="divide-y divide-border">
                    @forelse ($reviews as $review)
                        <article class="admin-review-item">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <strong>{{ $review->customer?->name ?? 'Customer' }}</strong>
                                <time class="text-xs text-text-dim">{{ $review->created_at?->format('M d, Y h:i A') }}</time>
                            </div>
                            <p class="mt-1 text-sm text-text-dim">{{ $review->rider_comment ?: $review->store_comment ?: 'No written comment.' }}</p>
                            <small>Rider: {{ $review->rider?->user?->name ?? 'N/A' }} · Store: {{ $review->store?->name ?? 'N/A' }}</small>
                        </article>
                    @empty
                        <p class="admin-empty">No customer reviews yet.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="admin-panel">
            <header class="admin-panel-heading"><h2>Operational overview</h2></header>
            <div class="admin-panel-body space-y-7">
                <div>
                    <h3 class="admin-subheading">Order volume (last 7 days)</h3>
                    <div class="admin-bars" role="img" aria-label="Order counts by day">
                        @php($maxOrders = max(1, (int) $orderVolume->max('count')))
                        @foreach ($orderVolume as $day)
                            <div class="admin-bar-column"><div class="admin-bar-track"><span style="height: {{ max(2, ($day['count'] / $maxOrders) * 100) }}%"></span></div><small>{{ $day['label'] }}</small><b>{{ $day['count'] }}</b></div>
                        @endforeach
                    </div>
                </div>
                <div>
                    <h3 class="admin-subheading">Peak delivery hours (this month)</h3>
                    <div class="admin-hour-list">
                        @forelse ($peakHours as $hour)
                            <div><span>{{ sprintf('%02d:00', $hour->hour) }}</span><div class="admin-hour-track"><i style="width: {{ min(100, max(2, $hour->total * 10)) }}%"></i></div><b>{{ $hour->total }}</b></div>
                        @empty
                            <p class="admin-empty !py-6">No completed deliveries this month.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>

    <section class="admin-panel mt-5">
        <header class="admin-panel-heading"><h2>Recent orders</h2><a href="{{ route('admin.orders.index') }}" class="table-link">View all orders →</a></header>
        <div class="overflow-x-auto">
            <table class="ledger min-w-[760px]">
                <thead><tr><th>Order #</th><th>Store</th><th>Customer</th><th>Status</th><th>Rider</th><th>Total</th><th>Created</th><th></th></tr></thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td class="font-semibold">{{ $order->order_number }}</td>
                            <td>{{ $order->store?->name ?? '—' }}</td>
                            <td>{{ $order->customer?->name ?? 'Customer' }}</td>
                            <td><span class="admin-status-dot"></span>{{ str_replace('_', ' ', ucfirst($order->status)) }}</td>
                            <td>{{ $order->rider?->user?->name ?? 'Unassigned' }}</td>
                            <td>₱{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td>{{ $order->created_at?->format('M d, Y h:i A') }}</td>
                            <td>@if (! in_array($order->status, ['delivered', 'completed', 'cancelled', 'rejected'], true))<form method="POST" action="{{ route('admin.orders.cancel', $order) }}">@csrf<input type="hidden" name="reason" value="Cancelled by super administrator"><button class="table-link danger" type="submit">Cancel</button></form>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="admin-empty">No orders have been placed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
