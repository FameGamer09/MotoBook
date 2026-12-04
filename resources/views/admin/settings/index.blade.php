@extends('layouts.admin', ['pageCss' => 'admin-dashboard'])
@section('title', 'Global Settings · MotoBook Super Admin')
@section('page-title', 'Global Settings')
@section('content')
    <section class="admin-panel">
        <header class="admin-panel-heading"><div><h2>Platform rules</h2><p>Set defaults used across customer orders and staff operations.</p></div><span class="admin-pill">Admin controlled</span></header>
        <div class="admin-panel-body">
            <div class="admin-info-notice">Only administrators can change these rules. The delivery fee is applied at checkout, and the delay threshold controls which active orders appear in the Delayed filter.</div>
            <form method="POST" action="{{ route('admin.settings.update') }}">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <label class="admin-setting-field">Global delivery fee (PHP)<span>Default delivery charge shown at checkout.</span><div><input class="input" type="number" min="0" step="0.01" name="global_delivery_fee" value="{{ old('global_delivery_fee', $settings['global_delivery_fee']) }}" required><b>PHP</b></div>@error('global_delivery_fee')<small>{{ $message }}</small>@enderror</label>
                    <label class="admin-setting-field">Bulk discount percent<span>Discount for qualifying bulk orders.</span><div><input class="input" type="number" min="0" max="100" step="0.01" name="bulk_discount_percent" value="{{ old('bulk_discount_percent', $settings['bulk_discount_percent']) }}" required><b>%</b></div>@error('bulk_discount_percent')<small>{{ $message }}</small>@enderror</label>
                    <label class="admin-setting-field">Bulk minimum orders<span>Number of orders required for a bulk discount.</span><div><input class="input" type="number" min="1" step="1" name="bulk_min_orders" value="{{ old('bulk_min_orders', $settings['bulk_min_orders']) }}" required><b>orders</b></div>@error('bulk_min_orders')<small>{{ $message }}</small>@enderror</label>
                    <label class="admin-setting-field">Order delay alert threshold<span>Minutes before an active order is flagged as delayed.</span><div><input class="input" type="number" min="1" step="1" name="delay_threshold_minutes" value="{{ old('delay_threshold_minutes', $settings['delay_threshold_minutes']) }}" required><b>min</b></div>@error('delay_threshold_minutes')<small>{{ $message }}</small>@enderror</label>
                    <label class="admin-setting-field">Maximum staff refund (PHP)<span>Refund limit before escalation is required.</span><div><input class="input" type="number" min="0" step="0.01" name="max_refund_amount" value="{{ old('max_refund_amount', $settings['max_refund_amount']) }}" required><b>PHP</b></div>@error('max_refund_amount')<small>{{ $message }}</small>@enderror</label>
                </div>
                <div class="admin-settings-actions"><p>Changes apply to new transactions after saving.</p><button class="btn-primary" type="submit">Save changes</button></div>
            </form>
        </div>
    </section>

    <section class="admin-panel mt-5">
        <header class="admin-panel-heading"><div><h2>Management API</h2><p>Connection used by the separate Motobook Management panel.</p></div></header>
        <div class="admin-panel-body grid grid-cols-1 gap-3 md:grid-cols-[2fr_1fr]">
            <div class="admin-api-box"><span>Current app health check</span><code>{{ url('/up') }}</code></div>
            <div class="admin-api-box"><span>Management panel</span><code>/A-management</code></div>
        </div>
    </section>
@endsection
