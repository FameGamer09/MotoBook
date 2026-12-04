<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RiderSecurityTopUp;
use App\Services\RiderSecurityTopUpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RiderSecurityTopUpController extends Controller
{
    public function index(): View
    {
        return view('admin.security-top-ups.index', [
            'topUps' => RiderSecurityTopUp::query()
                ->select([
                    'id', 'user_id', 'reviewed_by', 'amount', 'balance_after', 'payment_method',
                    'payment_reference', 'payment_proof_mime_type', 'status', 'review_note',
                    'reviewed_at', 'created_at', 'updated_at',
                ])
                ->with('user', 'reviewer')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function proof(RiderSecurityTopUp $topUp): Response
    {
        abort_unless($topUp->payment_proof_data && $topUp->payment_proof_mime_type, 404);
        abort_unless(in_array($topUp->payment_proof_mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response($topUp->payment_proof_data, 200, [
            'Content-Type' => $topUp->payment_proof_mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Content-Disposition' => 'inline; filename="gcash-payment-proof-'.$topUp->id.'.'.$this->extensionForMimeType($topUp->payment_proof_mime_type).'"',
        ]);
    }

    private function extensionForMimeType(string $mimeType): string
    {
        return match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'bin',
        };
    }

    public function approve(RiderSecurityTopUp $topUp, RiderSecurityTopUpService $service): RedirectResponse
    {
        $approved = $service->approve($topUp, (int) auth()->id());

        return back()->with('status', $approved ? 'Top-up approved and credited to the rider security deposit.' : 'This top-up has already been reviewed.');
    }

    public function reject(RiderSecurityTopUp $topUp, RiderSecurityTopUpService $service): RedirectResponse
    {
        $rejected = $service->reject($topUp, (int) auth()->id());

        return back()->with('status', $rejected ? 'Top-up request rejected.' : 'This top-up has already been reviewed.');
    }
}
