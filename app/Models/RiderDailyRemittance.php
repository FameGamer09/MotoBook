<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiderDailyRemittance extends Model
{
    protected $fillable = [
        'rider_id', 'collection_date', 'orders_completed', 'total_collected', 'commission_earned',
        'status', 'remitted_by', 'remitted_at',
    ];

    protected function casts(): array
    {
        return [
            'collection_date' => 'date',
            'orders_completed' => 'integer',
            'total_collected' => 'decimal:2',
            'commission_earned' => 'decimal:2',
            'remitted_at' => 'datetime',
        ];
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    public function remitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remitted_by');
    }
}
