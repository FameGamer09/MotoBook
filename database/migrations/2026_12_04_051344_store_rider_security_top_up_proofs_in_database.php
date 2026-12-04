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
        if (! Schema::hasColumn('rider_security_top_ups', 'payment_proof_data')) {
            Schema::table('rider_security_top_ups', function (Blueprint $table) {
                $table->mediumText('payment_proof_data')->charset('binary')->nullable()->after('payment_reference');
                $table->string('payment_proof_mime_type', 50)->nullable()->after('payment_proof_data');
            });
        }

        if (Schema::hasColumn('rider_security_top_ups', 'payment_proof_path')) {
            Schema::table('rider_security_top_ups', function (Blueprint $table) {
                $table->dropColumn('payment_proof_path');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = [];

        if (Schema::hasColumn('rider_security_top_ups', 'payment_proof_data')) {
            $columns[] = 'payment_proof_data';
        }

        if (Schema::hasColumn('rider_security_top_ups', 'payment_proof_mime_type')) {
            $columns[] = 'payment_proof_mime_type';
        }

        if ($columns !== []) {
            Schema::table('rider_security_top_ups', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }

        if (! Schema::hasColumn('rider_security_top_ups', 'payment_proof_path')) {
            Schema::table('rider_security_top_ups', function (Blueprint $table) {
                $table->string('payment_proof_path')->nullable()->after('payment_reference');
            });
        }
    }
};
