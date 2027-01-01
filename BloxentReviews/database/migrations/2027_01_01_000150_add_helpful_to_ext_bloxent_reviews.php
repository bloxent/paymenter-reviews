<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ext_bloxent_reviews', function (Blueprint $table): void {
            $table->unsignedInteger('had_days')->nullable()->after('text');
        });
        Schema::create('ext_bloxent_reviews_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('review_id')->constrained('ext_bloxent_reviews')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['review_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_reviews_votes');
        Schema::table('ext_bloxent_reviews', fn (Blueprint $table) => $table->dropColumn('had_days'));
    }
};
