<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gsc_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('site_url', 255);
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('status', 32)->default('connected');
            $table->timestamps();

            $table->unique(['project_id', 'site_url']);
        });

        Schema::create('gsc_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('query', 255);
            $table->string('page_url', 500);
            $table->string('device', 32)->default('desktop');
            $table->string('country', 16)->default('egy');
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->decimal('ctr', 6, 4)->default(0);
            $table->decimal('position', 6, 2)->default(0);
            $table->date('date');
            $table->timestamps();

            $table->index(['project_id', 'date']);
            $table->index(['project_id', 'query']);
        });

        Schema::create('technical_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('target_url', 500);
            $table->unsignedTinyInteger('score')->default(0);
            $table->json('summary')->nullable();
            $table->json('issues')->nullable();
            $table->string('status', 32)->default('completed');
            $table->timestamp('audited_at')->useCurrent();
            $table->timestamps();

            $table->index(['project_id', 'audited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_audits');
        Schema::dropIfExists('gsc_metrics');
        Schema::dropIfExists('gsc_connections');
    }
};
