<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prompt_runs', function (Blueprint $table) {
            $table->string('model', 80)->nullable()->after('engine');
            $table->string('search_mode', 40)->default('search_grounded')->after('model');
            $table->string('data_source', 40)->default('live_grounded')->after('search_mode');
            $table->string('run_status', 24)->default('completed')->after('data_source');
            $table->decimal('api_cost_usd', 10, 6)->default(0)->after('run_status');
            $table->json('verified_citations')->nullable()->after('competitors');
        });

        Schema::table('geo_fixes', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()->after('article_id');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->string('publish_error', 500)->nullable()->after('retested_at');
        });
    }

    public function down(): void
    {
        Schema::table('geo_fixes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approved_at', 'publish_error']);
        });

        Schema::table('prompt_runs', function (Blueprint $table) {
            $table->dropColumn(['model', 'search_mode', 'data_source', 'run_status', 'api_cost_usd', 'verified_citations']);
        });
    }
};
