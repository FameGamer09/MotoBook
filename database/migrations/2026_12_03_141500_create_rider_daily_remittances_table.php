<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rider_daily_remittances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rider_id')->constrained()->cascadeOnDelete();
            $table->date('collection_date');
            $table->unsignedInteger('orders_completed')->default(0);
            $table->decimal('total_collected', 10, 2)->default(0);
            $table->decimal('commission_earned', 10, 2)->default(0);
            $table->enum('status', ['pending', 'remitted'])->default('pending');
            $table->foreignId('remitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('remitted_at')->nullable();
            $table->timestamps();
            $table->unique(['rider_id', 'collection_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rider_daily_remittances');
    }
};
