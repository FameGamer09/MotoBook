@extends('layouts.admin', ['pageCss' => 'admin-riders'])
@section('title', 'Riders · MotoBook Super Admin')
@section('page-title', 'Riders Management')
@section('content')
    <section class="admin-panel mb-5">
        <header class="admin-panel-heading"><h2>Add rider</h2><a href="{{ route('admin.riders.export') }}" class="admin-proof-link">Export CSV</a></header>
        <div class="admin-panel-body">
            <form method="POST" action="{{ route('admin.riders.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @csrf
                <label class="admin-field">Full name<input name="name" value="{{ old('name') }}" required class="input">@error('name')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Email<input name="email" type="email" value="{{ old('email') }}" required class="input">@error('email')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Phone<input name="phone" value="{{ old('phone') }}" required class="input"></label>
                <label class="admin-field">Vehicle<select name="vehicle_type" class="select"><option value="motorcycle">Motorcycle</option><option value="bicycle">Bicycle</option><option value="car">Car</option></select></label>
                <label class="admin-field">Plate number<input name="plate_number" value="{{ old('plate_number') }}" class="input"></label>
                <label class="admin-field">License number<input name="license_number" value="{{ old('license_number') }}" class="input"></label>
                <label class="admin-field">Temporary password<input name="password" type="password" minlength="8" required class="input" autocomplete="new-password"></label>
                <div class="flex items-end"><button class="btn-primary" type="submit">Add rider</button></div>
            </form>
        </div>
    </section>

    <section class="admin-panel">
        <header class="admin-panel-heading"><h2>Riders master directory</h2></header>
        <div class="admin-panel-body">
            <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
                <label class="admin-field min-w-56">Search<input name="search" value="{{ $search }}" class="input" placeholder="Name, email, plate..."></label>
                <label class="admin-field min-w-44">Filter status<select name="status" class="select"><option value="">All riders</option><option value="pending" @selected($status === 'pending')>Pending verification</option><option value="verified" @selected($status === 'verified')>Verified</option><option value="online" @selected($status === 'online')>Online</option><option value="busy" @selected($status === 'busy')>On trip</option><option value="offline" @selected($status === 'offline')>Offline</option></select></label>
                <button class="btn-primary" type="submit">Apply</button>
            </form>
            <div class="overflow-x-auto">
                <table class="ledger min-w-[1050px]"><thead><tr><th>Rider name</th><th>Contact</th><th>Vehicle</th><th>Status</th><th>Verification</th><th>Rating</th><th>Deliveries</th><th>Actions</th></tr></thead><tbody>
                    @forelse ($riders as $rider)
                        <tr>
                            <td class="font-semibold">{{ $rider->user?->name ?? 'Rider' }}<small class="block text-text-dim">RDR-{{ str_pad((string) $rider->id, 3, '0', STR_PAD_LEFT) }}</small></td>
                            <td>{{ $rider->user?->phone ?? '—' }}<small class="block text-text-dim">{{ $rider->user?->email }}</small></td>
                            <td>{{ ucfirst($rider->vehicle_type) }}<small class="block text-text-dim">{{ $rider->plate_number ?: 'No plate' }}</small></td>
                            <td><span class="admin-state-pill {{ $rider->status === 'online' ? 'ok' : '' }}">{{ ucfirst($rider->status) }}</span></td>
                            <td><span class="admin-state-pill {{ $rider->is_verified ? 'ok' : '' }}">{{ $rider->is_verified ? 'Verified' : 'Pending' }}</span></td>
                            <td class="whitespace-nowrap text-amber-500">★ {{ number_format((float) $rider->rating, 1) }}</td>
                            <td>{{ number_format($rider->total_deliveries) }}</td>
                            <td><a href="{{ route('admin.riders.show', $rider) }}" class="admin-proof-link">View profile</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="admin-empty">No riders match your filters.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
            <div class="admin-pagination">{{ $riders->links() }}</div>
        </div>
    </section>
@endsection
