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
        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('keyword');
            $table->unsignedInteger('location_code')->default(2818);
            $table->string('language_code', 10)->default('ar');
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'keyword']);
            $table->index(['keyword', 'location_code', 'language_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};
