<?php

use Illuminate\Support\Facades\Schema;

test('rider daily remittances table exists', function () {
    expect(Schema::hasTable('rider_daily_remittances'))->toBeTrue();
    expect(Schema::hasColumns('rider_daily_remittances', [
        'rider_id',
        'collection_date',
        'orders_completed',
        'total_collected',
        'commission_earned',
        'status',
        'remitted_by',
        'remitted_at',
    ]))->toBeTrue();
});
