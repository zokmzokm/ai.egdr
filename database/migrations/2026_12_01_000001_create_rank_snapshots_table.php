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
        Schema::create('rank_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('keyword_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->nullable();
            $table->unsignedSmallInteger('previous_position')->nullable();
            $table->smallInteger('delta')->default(0);
            $table->string('ranking_url', 2048)->nullable();
            $table->boolean('ai_overview_cited')->default(false);
            $table->json('serp_features')->nullable();
            $table->string('source', 32)->default('synthetic');
            $table->timestamp('checked_at')->useCurrent();
            $table->timestamps();

            $table->index(['project_id', 'checked_at']);
            $table->index(['keyword_id', 'checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rank_snapshots');
    }
};
