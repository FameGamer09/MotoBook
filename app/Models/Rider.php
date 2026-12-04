<?php

namespace App\Models;

use Database\Factories\RiderProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rider extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (Rider $rider): void {
            if (! $rider->wasRecentlyCreated && ! $rider->wasChanged('status')) {
                return;
            }

            if ($rider->status === 'offline') {
                $rider->onlineSessions()
                    ->whereNull('ended_at')
                    ->latest('started_at')
                    ->first()
                    ?->update(['ended_at' => now()]);

                return;
            }

            if (in_array($rider->status, ['online', 'busy'], true)
                && ! $rider->onlineSessions()->whereNull('ended_at')->exists()) {
                $rider->onlineSessions()->create(['started_at' => now()]);
            }
        });
    }

    protected static function newFactory()
    {
        return RiderProfileFactory::new();
    }

    protected $fillable = [
        'user_id', 'vehicle_type', 'plate_number', 'license_number', 'license_photo',
        'status', 'current_latitude', 'current_longitude', 'current_location_accuracy_m',
        'current_location_updated_at', 'rating', 'level',
        'total_deliveries', 'acceptance_rate', 'cancellation_rate', 'is_verified', 'dispatch_turn_at',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'rating' => 'decimal:1',
        'acceptance_rate' => 'decimal:2',
        'cancellation_rate' => 'decimal:2',
        'current_latitude' => 'decimal:7',
        'current_longitude' => 'decimal:7',
        'current_location_accuracy_m' => 'decimal:2',
        'current_location_updated_at' => 'datetime',
        'dispatch_turn_at' => 'datetime',
    ];

    // ---- Relationships ----

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function deliveryOffers(): HasMany
    {
        return $this->hasMany(RiderDeliveryOffer::class);
    }

    public function locationLogs(): HasMany
    {
        return $this->hasMany(RiderLocationLog::class);
    }

    public function onlineSessions(): HasMany
    {
        return $this->hasMany(RiderOnlineSession::class);
    }

    public function dailyRemittances(): HasMany
    {
        return $this->hasMany(RiderDailyRemittance::class);
    }

    // ---- Helpers ----

    public function isOnline(): bool
    {
        return $this->status === 'online';
    }
}
