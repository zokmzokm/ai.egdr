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
        Schema::create('serp_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serp_snapshot_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('url', 2048);
            $table->string('domain');
            $table->string('title');
            $table->json('headings')->nullable();
            $table->json('terms')->nullable();
            $table->json('faq')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->timestamps();

            $table->index(['serp_snapshot_id', 'position']);
            $table->index('domain');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('serp_results');
    }
};
