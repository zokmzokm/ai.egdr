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
        Schema::create('gateways', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['ai', 'serp', 'payment', 'messaging']);
            $table->string('name');
            $table->string('driver');
            $table->text('credentials'); // Encrypted JSON with API keys/secrets
            $table->json('settings')->nullable(); // Driver settings (models, token costs, rates)
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->integer('sort')->default(0);
            $table->timestamps();

            $table->index(['type', 'is_active', 'is_default']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gateways');
    }
};
