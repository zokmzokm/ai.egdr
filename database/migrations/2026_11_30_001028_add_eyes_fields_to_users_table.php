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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->boolean('is_admin')->default(false)->after('password');
            $table->integer('ai_credits_balance')->default(10)->after('is_admin');
            $table->string('locale', 10)->default('ar')->after('ai_credits_balance');
            $table->string('google_id')->nullable()->after('locale');
            $table->string('avatar')->nullable()->after('google_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'is_admin',
                'ai_credits_balance',
                'locale',
                'google_id',
                'avatar',
            ]);
        });
    }
};
