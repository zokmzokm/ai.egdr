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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('domain');
            $table->json('brand_names')->nullable();
            $table->unsignedInteger('default_location_code')->default(2818); // Default Egypt
            $table->string('wp_url')->nullable();
            $table->string('wp_username')->nullable();
            $table->text('wp_app_password')->nullable(); // Encrypted application password
            $table->enum('dialect', ['fusha', 'egyptian'])->default('fusha');
            $table->timestamps();

            $table->index(['user_id', 'domain']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
