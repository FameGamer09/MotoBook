@extends('layouts.admin', ['pageCss' => 'admin-merchants'])
@section('title', 'Partnership Stores · MotoBook Super Admin')
@section('page-title', 'Partnership Stores')
@section('content')
    <section class="admin-panel mb-5">
        <header class="admin-panel-heading"><h2>Add new partnership store</h2></header>
        <div class="admin-panel-body">
            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.merchants.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @csrf
                <label class="admin-field">Store name<input name="store_name" value="{{ old('store_name') }}" required class="input">@error('store_name')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Category<input name="category" value="{{ old('category') }}" required class="input" placeholder="Fast food, grocery..."></label>
                <label class="admin-field xl:col-span-2">Branch address<input id="branch_address" name="branch_address" value="{{ old('branch_address') }}" required class="input">@error('branch_address')<small>{{ $message }}</small>@enderror</label>
                <div class="admin-location-picker xl:col-span-4" data-location-picker data-map-picker data-latitude-target="latitude" data-longitude-target="longitude" data-address-target="branch_address" data-boundary-url="{{ asset('data/oriental-mindoro-boundary.geojson') }}">
                    <div class="admin-location-search">
                        <label class="admin-field">Find address on map<input type="search" data-address-search class="input" placeholder="Search a street, landmark, or place" autocomplete="off"></label>
                        <button class="btn-primary" type="button" data-address-search-button>Find location</button>
                    </div>
                    <p class="location-map-instructions">Search for the address, then adjust the pin to the exact branch entrance. The address and coordinates will be filled in automatically.</p>
                    <div class="admin-location-map" data-location-map aria-label="Choose the partnership store location on the map"></div>
                    <button class="admin-location-current" type="button" data-use-current-location>Use this device's location</button>
                    <p class="admin-location-status" data-location-status role="status" aria-live="polite">Search for an address or click the map to set the branch location.</p>
                    @error('latitude')<small>{{ $message }}</small>@enderror
                    @error('longitude')<small>{{ $message }}</small>@enderror
                    <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude') }}">
                    <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude') }}">
                </div>
                <label class="admin-field">Contact phone<input name="contact_phone" value="{{ old('contact_phone') }}" class="input"></label>
                <label class="admin-field">Contact email<input name="contact_email" type="email" value="{{ old('contact_email') }}" class="input"></label>
                <label class="admin-field">Operating hours<input name="operating_hours" value="{{ old('operating_hours', '08:00 - 22:00') }}" class="input"></label>
                <label class="admin-field">Commission rate (%)<input name="commission_rate" type="number" min="0" max="100" step="0.01" value="{{ old('commission_rate', '10.00') }}" required class="input"></label>
                <label class="admin-field">Store owner / manager<input name="owner_name" value="{{ old('owner_name') }}" required class="input">@error('owner_name')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Owner email (login)<input name="owner_email" type="email" value="{{ old('owner_email') }}" required class="input">@error('owner_email')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Owner temporary password<input name="owner_password" type="password" required minlength="8" class="input" autocomplete="new-password"></label>
                <label class="admin-field">Tax identification (TIN)<input name="tax_id" value="{{ old('tax_id') }}" class="input"></label>
                <label class="admin-field">Business permit upload<input name="business_permit" type="file" accept=".pdf,.jpg,.jpeg,.png" class="input">@error('business_permit')<small>{{ $message }}</small>@enderror</label>
                <div class="sm:col-span-2 xl:col-span-4"><button class="btn-primary" type="submit">Onboard store</button></div>
            </form>
        </div>
    </section>
    @include('components.location-picker-script')

    <section class="admin-panel">
        <header class="admin-panel-heading"><h2>Partner stores directory</h2><a href="{{ route('admin.merchants.export') }}" class="admin-signout">Export CSV</a></header>
        <div class="admin-panel-body">
            <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
                <label class="admin-field min-w-56">Search<input name="search" value="{{ $search }}" class="input" placeholder="Store name, address..."></label>
                <label class="admin-field min-w-44">Status<select name="status" class="select"><option value="">All stores</option><option value="open" @selected($status === 'open')>Open</option><option value="paused" @selected($status === 'paused')>Paused</option></select></label>
                <button class="btn-primary" type="submit">Filter</button>
            </form>
            <div class="overflow-x-auto">
                <table class="ledger min-w-[950px]"><thead><tr><th>Store name</th><th>Branch location</th><th>Operating hours</th><th>Status</th><th>Total orders</th><th>Commission</th><th>Actions</th></tr></thead><tbody>
                    @forelse ($stores as $store)
                        <tr>
                            <td class="font-semibold">{{ $store->name }}<small class="block text-text-dim">{{ $store->category ?? 'Uncategorized' }}</small></td>
                            <td>{{ $store->address }}</td>
                            <td>{{ is_array($store->opening_hours) ? implode(' · ', $store->opening_hours) : ($store->opening_hours ?: '—') }}</td>
                            <td><span class="admin-state-pill {{ $store->is_open ? 'ok' : '' }}">{{ $store->is_open ? 'Open' : 'Paused' }}</span></td>
                            <td>{{ $store->orders_count }}</td>
                            <td>{{ number_format((float) $store->commission_rate, 2) }}%</td>
                            <td><div class="flex flex-wrap gap-2"><a href="{{ route('admin.merchants.show', $store) }}" class="admin-proof-link">View</a><form method="POST" action="{{ route('admin.merchants.availability', $store) }}">@csrf @method('PATCH')<input type="hidden" name="is_open" value="{{ $store->is_open ? 0 : 1 }}"><button class="admin-signout" type="submit">{{ $store->is_open ? 'Pause' : 'Force open' }}</button></form></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No partnership stores match your filters.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
            <div class="admin-pagination">{{ $stores->links() }}</div>
        </div>
    </section>
@endsection
