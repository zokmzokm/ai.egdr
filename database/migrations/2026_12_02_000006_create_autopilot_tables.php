<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autopilot_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('emergency_paused')->default(false);
            $table->boolean('auto_publish_approved')->default(false);
            $table->decimal('monthly_budget_usd', 8, 2)->default(25.00);
            $table->decimal('spent_this_month_usd', 10, 4)->default(0);
            $table->json('rules')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('autopilot_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('cadence', 24)->default('daily');
            $table->string('task_type', 48);
            $table->unsignedTinyInteger('priority_score')->default(50);
            $table->string('title', 255);
            $table->text('recommendation');
            $table->string('status', 32)->default('pending_approval');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->json('result')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autopilot_tasks');
        Schema::dropIfExists('autopilot_configs');
    }
};
