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
        if (! Schema::hasColumn('rider_security_top_ups', 'payment_proof_path')) {
            Schema::table('rider_security_top_ups', function (Blueprint $table) {
                $table->string('payment_proof_path')->nullable()->after('payment_reference');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('rider_security_top_ups', 'payment_proof_path')) {
            Schema::table('rider_security_top_ups', function (Blueprint $table) {
                $table->dropColumn('payment_proof_path');
            });
        }
    }
};
