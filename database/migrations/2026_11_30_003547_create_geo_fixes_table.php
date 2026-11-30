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
        Schema::create('geo_fixes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prompt_run_id')->nullable()->constrained('prompt_runs')->nullOnDelete();
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->enum('status', ['detected', 'generated', 'published', 'retested', 'closed'])->default('detected');
            $table->json('before')->nullable();
            $table->json('fix_content')->nullable(); // Generated Direct-Answer block & FAQ
            $table->json('after')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('retested_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('geo_fixes');
    }
};
