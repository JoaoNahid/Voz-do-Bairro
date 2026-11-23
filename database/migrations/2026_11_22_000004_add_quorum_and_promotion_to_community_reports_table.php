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
        Schema::table('community_reports', function (Blueprint $table) {
            $table->boolean('is_promoted')->default(false)->after('local_score');
            $table->timestamp('promoted_at')->nullable()->after('is_promoted');
            $table->decimal('quorum_percentage', 5, 1)->default(0.0)->after('promoted_at');

            $table->index(['is_promoted', 'status', 'quorum_percentage'], 'idx_community_reports_promotion');
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->index(['addressable_type', 'bairro'], 'idx_addresses_user_bairro');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropIndex('idx_addresses_user_bairro');
        });

        Schema::table('community_reports', function (Blueprint $table) {
            $table->dropIndex('idx_community_reports_promotion');
            $table->dropColumn(['is_promoted', 'promoted_at', 'quorum_percentage']);
        });
    }
};
