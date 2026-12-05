<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        $database = DB::connection('management');
        $complaints = collect();
        $merchantTickets = collect();

        if (Schema::connection('management')->hasTable('complaint_tickets')) {
            $complaints = $database->table('complaint_tickets')
                ->leftJoin('orders', 'orders.id', '=', 'complaint_tickets.order_id')
                ->leftJoin('partnership_stores', 'partnership_stores.id', '=', 'complaint_tickets.store_id')
                ->select([
                    'complaint_tickets.id', 'complaint_tickets.ticket_number', 'complaint_tickets.category',
                    'complaint_tickets.description', 'complaint_tickets.status', 'complaint_tickets.resolution_notes',
                    'complaint_tickets.customer_name', 'complaint_tickets.customer_phone', 'complaint_tickets.created_at',
                    'orders.order_number', 'partnership_stores.store_name',
                ])
                ->latest('complaint_tickets.created_at')
                ->limit(100)
                ->get();
        }

        if (Schema::connection('management')->hasTable('merchant_help_tickets')) {
            $merchantTickets = $database->table('merchant_help_tickets')
                ->leftJoin('partnership_stores', 'partnership_stores.id', '=', 'merchant_help_tickets.store_id')
                ->select([
                    'merchant_help_tickets.id', 'merchant_help_tickets.ticket_number', 'merchant_help_tickets.subject',
                    'merchant_help_tickets.category', 'merchant_help_tickets.message', 'merchant_help_tickets.status',
                    'merchant_help_tickets.staff_reply', 'merchant_help_tickets.created_at', 'partnership_stores.store_name',
                ])
                ->latest('merchant_help_tickets.created_at')
                ->limit(100)
                ->get();
        }

        return view('admin.support.index', compact('complaints', 'merchantTickets'));
    }

    public function update(Request $request, string $type, int $ticket): RedirectResponse
    {
        abort_unless(in_array($type, ['customer', 'merchant'], true), 404);

        $allowedStatuses = $type === 'customer'
            ? ['open', 'in_review', 'resolved', 'rejected']
            : ['open', 'in_progress', 'resolved'];

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', $allowedStatuses)],
            'reply' => ['nullable', 'string', 'max:5000'],
        ]);

        $table = $type === 'customer' ? 'complaint_tickets' : 'merchant_help_tickets';
        abort_unless(Schema::connection('management')->hasTable($table), 404);

        $user = $request->user();
        $changes = $type === 'customer'
            ? ['status' => $validated['status'], 'resolution_notes' => $validated['reply'] ?? null]
            : ['status' => $validated['status'], 'staff_reply' => $validated['reply'] ?? null];

        if ($type === 'customer' && $user->legacy_account_source === 'staff') {
            $changes['assigned_staff_id'] = $user->legacy_account_id;
        }

        $ticketQuery = DB::connection('management')->table($table)->where('id', $ticket);
        abort_unless($ticketQuery->exists(), 404);
        $ticketQuery->update($changes);

        if ($user->legacy_account_source === 'staff' && Schema::connection('management')->hasTable('staff_activity_log')) {
            DB::connection('management')->table('staff_activity_log')->insert([
                'staff_id' => $user->legacy_account_id,
                'action' => "Updated {$type} support ticket {$ticket} to {$validated['status']}",
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }

        return redirect()->route('admin.support.index')->with('status', 'Ticket updated.');
    }
}
