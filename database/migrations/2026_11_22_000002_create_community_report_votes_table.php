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
        Schema::create('community_report_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_report_id')->constrained('community_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('vote_type', 20); // favorable, unfavorable
            $table->boolean('is_local_resident')->default(false);
            $table->timestamps();

            $table->unique(['community_report_id', 'user_id']);
            $table->index(['community_report_id', 'vote_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('community_report_votes');
    }
};
