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
            $table->unsignedInteger('upvotes_count')->default(0)->after('votes_count');
            $table->unsignedInteger('downvotes_count')->default(0)->after('upvotes_count');
            $table->integer('score')->default(0)->after('downvotes_count');
            $table->unsignedInteger('local_upvotes_count')->default(0)->after('score');
            $table->unsignedInteger('local_downvotes_count')->default(0)->after('local_upvotes_count');
            $table->integer('local_score')->default(0)->after('local_downvotes_count');

            $table->index('score');
            $table->index('local_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('community_reports', function (Blueprint $table) {
            $table->dropIndex(['score']);
            $table->dropIndex(['local_score']);
            $table->dropColumn([
                'upvotes_count',
                'downvotes_count',
                'score',
                'local_upvotes_count',
                'local_downvotes_count',
                'local_score',
            ]);
        });
    }
};
