<?php

namespace App\Models\Concerns;

use App\Models\Scopes\StoreScope;
use App\Models\Store;

trait BelongsToStore
{
    protected static function bootBelongsToStore(): void
    {
        static::addGlobalScope(new StoreScope);

        static::creating(function ($model) {
            $user = auth()->user();
            $store = $user?->currentStore();

            if ($store && empty($model->store_id)) {
                $model->store_id = $store->id;
            }
        });
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
