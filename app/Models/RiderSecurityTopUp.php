<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiderSecurityTopUp extends Model
{
    protected $fillable = [
        'user_id',
        'reviewed_by',
        'amount',
        'balance_after',
        'payment_method',
        'payment_reference',
        'payment_proof_data',
        'payment_proof_mime_type',
        'status',
        'review_note',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    protected $hidden = ['payment_proof_data'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
