@extends('layouts.admin', ['pageCss' => 'admin-dashboard'])
@section('title', 'Management Staff · MotoBook Super Admin')
@section('page-title', 'Staff Management')
@section('content')
    <section class="admin-panel mb-5">
        <header class="admin-panel-heading"><h2>Add new staff</h2></header>
        <div class="admin-panel-body">
            <form method="POST" action="{{ route('admin.staff.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-6">
                @csrf
                <label class="admin-field">Full name<input name="name" value="{{ old('name') }}" required maxlength="255" class="input">@error('name')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Email<input name="email" type="email" value="{{ old('email') }}" required class="input">@error('email')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Phone<input name="phone" value="{{ old('phone') }}" class="input"></label>
                <label class="admin-field">Role / permissions<select name="role" required class="select">@foreach ($assignmentRoles as $value => $label)<option value="{{ $value }}" @selected(old('role', 'cashier') === $value)>{{ $label }}</option>@endforeach</select>@error('role')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Assigned store<select name="assigned_store_id" class="select"><option value="">No assigned store</option>@foreach ($stores as $store)<option value="{{ $store->id }}" @selected((string) old('assigned_store_id') === (string) $store->id)>{{ $store->name }} - {{ $store->address }}</option>@endforeach</select><small>Required for Store Manager. <a href="{{ route('admin.merchants.index') }}">Add a new partnership store</a></small>@error('assigned_store_id')<small>{{ $message }}</small>@enderror</label>
                <label class="admin-field">Temporary password<input name="password" type="password" required minlength="8" class="input" autocomplete="new-password">@error('password')<small>{{ $message }}</small>@enderror</label>
                <div class="sm:col-span-2 xl:col-span-6"><button class="btn-primary" type="submit">Add staff member</button></div>
            </form>
        </div>
    </section>

    <section class="admin-panel">
        <header class="admin-panel-heading"><h2>Staff directory</h2></header>
        <div class="admin-panel-body">
            <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
                <label class="admin-field min-w-52">Search<input name="search" value="{{ $search }}" class="input" placeholder="Name, email, ID..."></label>
                <label class="admin-field min-w-44">Status<select name="status" class="select"><option value="">All staff</option><option value="active" @selected($status === 'active')>Active</option><option value="inactive" @selected($status === 'inactive')>Deactivated</option></select></label>
                <button class="btn-primary" type="submit">Filter</button>
            </form>
            <div class="overflow-x-auto">
                <table class="ledger min-w-[800px]"><thead><tr><th>Staff ID</th><th>Full name</th><th>Assigned store</th><th>Role / permissions</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>
                    @forelse ($staff as $member)
                        <tr><td>{{ sprintf('STF-%03d', $member->id) }}</td><td class="font-semibold">{{ $member->name }}<small class="block text-text-dim">{{ $member->email }}</small></td><td>{{ $member->assigned_store_name ?? $member->legacy_store_name ?? 'System' }}@if ($member->assigned_store_address ?? $member->legacy_store_address)<small class="block text-text-dim">{{ $member->assigned_store_address ?? $member->legacy_store_address }}</small>@endif</td><td>{{ $staffRoles[$member->role] }}</td><td><span class="admin-state-pill {{ $member->status === 'active' ? 'ok' : '' }}">{{ ucfirst($member->status) }}</span></td><td>{{ $member->created_at?->format('M d, Y') }}</td><td><form method="POST" action="{{ route('admin.staff.status', $member) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $member->status === 'active' ? 'inactive' : 'active' }}"><button class="admin-proof-link {{ $member->status === 'active' ? 'danger' : '' }}" type="submit">{{ $member->status === 'active' ? 'Deactivate' : 'Reactivate' }}</button></form></td></tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No staff accounts match your filters.</td></tr>
                    @endforelse
                </tbody></table>
            </div>
            <div class="admin-pagination">{{ $staff->links() }}</div>
        </div>
    </section>
@endsection
