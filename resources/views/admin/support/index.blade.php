@extends('layouts.admin', ['pageCss' => 'admin-dashboard'])

@section('title', 'Support Tickets · MotoBook')
@section('page-title', 'Support Tickets')

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-5 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Customer Support</p>
                    <h2 class="mt-1 text-xl font-bold text-slate-900">Order complaints</h2>
                </div>
                <span class="rounded-full bg-cyan-50 px-3 py-1 text-sm font-semibold text-cyan-800">{{ $complaints->count() }}</span>
            </div>

            <div class="grid gap-4">
                @forelse ($complaints as $ticket)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $ticket->ticket_number }} · {{ str_replace('_', ' ', ucfirst($ticket->category)) }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $ticket->customer_name }} · {{ $ticket->customer_phone ?: 'No phone listed' }}</p>
                                <p class="text-sm text-slate-500">Order {{ $ticket->order_number ?: '—' }} · {{ $ticket->store_name ?: 'Store not listed' }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase text-slate-700">{{ str_replace('_', ' ', $ticket->status) }}</span>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $ticket->description }}</p>

                        <form method="POST" action="{{ route('admin.support.update', ['type' => 'customer', 'ticket' => $ticket->id]) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4">
                            @csrf
                            @method('PATCH')
                            <label class="grid gap-1 text-sm font-medium text-slate-700">
                                Status
                                <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-cyan-500 focus:ring-cyan-500">
                                    @foreach (['open', 'in_review', 'resolved', 'rejected'] as $status)
                                        <option value="{{ $status }}" @selected($ticket->status === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-1 text-sm font-medium text-slate-700">
                                Resolution notes
                                <textarea name="reply" rows="2" maxlength="5000" class="rounded-lg border-slate-300 text-sm focus:border-cyan-500 focus:ring-cyan-500" placeholder="Add an update for the customer support record">{{ old('reply', $ticket->resolution_notes) }}</textarea>
                            </label>
                            <button class="justify-self-end rounded-lg bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-700" type="submit">Save complaint</button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-xl bg-slate-50 p-5 text-sm text-slate-500">No customer complaints were found.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-5 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Merchant Support</p>
                    <h2 class="mt-1 text-xl font-bold text-slate-900">Help desk requests</h2>
                </div>
                <span class="rounded-full bg-cyan-50 px-3 py-1 text-sm font-semibold text-cyan-800">{{ $merchantTickets->count() }}</span>
            </div>

            <div class="grid gap-4">
                @forelse ($merchantTickets as $ticket)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $ticket->ticket_number }} · {{ $ticket->subject }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $ticket->store_name ?: 'Store not listed' }} · {{ str_replace('_', ' ', ucfirst($ticket->category)) }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase text-slate-700">{{ str_replace('_', ' ', $ticket->status) }}</span>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $ticket->message }}</p>

                        <form method="POST" action="{{ route('admin.support.update', ['type' => 'merchant', 'ticket' => $ticket->id]) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4">
                            @csrf
                            @method('PATCH')
                            <label class="grid gap-1 text-sm font-medium text-slate-700">
                                Status
                                <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-cyan-500 focus:ring-cyan-500">
                                    @foreach (['open', 'in_progress', 'resolved'] as $status)
                                        <option value="{{ $status }}" @selected($ticket->status === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-1 text-sm font-medium text-slate-700">
                                Staff reply
                                <textarea name="reply" rows="2" maxlength="5000" class="rounded-lg border-slate-300 text-sm focus:border-cyan-500 focus:ring-cyan-500" placeholder="Write a reply for the store">{{ old('reply', $ticket->staff_reply) }}</textarea>
                            </label>
                            <button class="justify-self-end rounded-lg bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-700" type="submit">Save help request</button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-xl bg-slate-50 p-5 text-sm text-slate-500">No merchant help requests were found.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
