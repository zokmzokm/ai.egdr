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
        Schema::create('prompt_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prompt_id')->constrained()->cascadeOnDelete();
            $table->string('engine');
            $table->longText('answer')->nullable();
            $table->boolean('brand_mentioned')->default(false);
            $table->boolean('url_cited')->default(false);
            $table->string('citation_url', 2048)->nullable();
            $table->json('competitors')->nullable();
            $table->foreignId('ai_call_id')->nullable()->constrained('ai_calls')->nullOnDelete();
            $table->timestamp('run_at');
            $table->timestamps();

            $table->index(['prompt_id', 'engine', 'run_at']);
            $table->index('url_cited');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prompt_runs');
    }
};
