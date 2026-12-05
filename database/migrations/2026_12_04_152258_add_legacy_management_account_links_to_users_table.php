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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('customer')->change();
            $table->string('legacy_role', 40)->nullable()->after('role');
            $table->string('legacy_account_source', 40)->nullable()->after('legacy_role');
            $table->unsignedBigInteger('legacy_account_id')->nullable()->after('legacy_account_source');
            $table->unsignedBigInteger('management_store_id')->nullable()->after('legacy_account_id');
            $table->unique(['legacy_account_source', 'legacy_account_id'], 'users_legacy_account_unique');
            $table->index('management_store_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_legacy_account_unique');
            $table->dropIndex(['management_store_id']);
            $table->dropColumn([
                'legacy_role',
                'legacy_account_source',
                'legacy_account_id',
                'management_store_id',
            ]);
        });
    }
};
