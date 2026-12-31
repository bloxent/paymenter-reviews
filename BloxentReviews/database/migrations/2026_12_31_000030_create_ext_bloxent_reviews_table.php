<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->string('name', 40);
            $table->text('text')->nullable();
            $table->string('state', 20)->default('shown');
            $table->string('why', 20)->nullable();
            $table->text('answer')->nullable();
            $table->dateTime('answered_at')->nullable();
            $table->dateTime('written_at');
            $table->timestamps();
            $table->unique(['product_id', 'user_id']);
            $table->index(['product_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_reviews');
    }
};
