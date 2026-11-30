<?php

namespace Database\Seeders;

use App\Models\Gateway;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with default plans, settings, admin user, and gateway placeholders.
     */
    public function run(): void
    {
        // 1. Seed Default Subscription Plans
        Plan::seedDefaultPlans();
        $plansCount = Plan::count();
        $this->command?->info("✓ تم تجهيز خطط الاشتراكات الافتراضية بنجاح ({$plansCount} خطط: Basic, Pro, Business).");

        // 2. Seed Default Admin User
        $adminEmail = env('ADMIN_EMAIL', 'admin@ai.egdr.net');
        $adminPassword = env('ADMIN_PASSWORD', 'admin123456');

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => env('ADMIN_NAME', 'مدير منصة Eyes'),
                'password' => Hash::make($adminPassword),
                'phone' => '01000000000',
                'is_admin' => true,
                'ai_credits_balance' => 10000,
                'locale' => 'ar',
                'email_verified_at' => now(),
            ]
        );

        // Ensure is_admin is true if user already existed
        if (! $admin->is_admin) {
            $admin->is_admin = true;
            $admin->save();
        }

        $this->command?->info("✓ تم تجهيز حساب الأدمن الرئيسي بنجاح: {$admin->email} (كلمة المرور الافتراضية: {$adminPassword})");

        // 2.1 Seed Default Demo Client User (for testing client experience)
        $client = User::firstOrCreate(
            ['email' => 'client@ai.egdr.net'],
            [
                'name' => 'عميل تجريبي (تجربة المستخدم)',
                'password' => Hash::make('client123456'),
                'phone' => '01012345678',
                'is_admin' => false,
                'ai_credits_balance' => 10,
                'locale' => 'ar',
                'email_verified_at' => now(),
            ]
        );
        $this->command?->info("✓ تم تجهيز حساب العميل التجريبي: {$client->email} (كلمة المرور: client123456)");

        // 2.2 Seed Demo Project for client
        $demoProject = \App\Models\Project::firstOrCreate(
            ['domain' => 'zaqam-clinic.com'],
            [
                'user_id' => $client->id,
                'name' => 'عيادات د. محمد الزقم للتغذية والعلاج الطبيعي',
                'niche' => 'medical',
                'default_location_code' => 2818, // Egypt
                'dialect' => 'egyptian',
                'wp_url' => 'https://zaqam-clinic.com',
            ]
        );

        \App\Models\Keyword::firstOrCreate(
            ['project_id' => $demoProject->id, 'keyword' => 'أفضل تقنيات تفتيت الدهون الموضعية'],
            [
                'location_code' => 2818,
                'language_code' => 'ar',
                'last_checked_at' => now(),
            ]
        );

        \App\Models\Keyword::firstOrCreate(
            ['project_id' => $demoProject->id, 'keyword' => 'علاج الانزلاق الغضروفي بدون جراحة'],
            [
                'location_code' => 2818,
                'language_code' => 'ar',
                'last_checked_at' => now(),
            ]
        );

        // 3. Seed Default System Settings
        Setting::set('exchange_rate_usd_egp', (float) env('EXCHANGE_RATE_USD_EGP', 50.00));
        Setting::set('initial_free_credits', (int) env('INITIAL_FREE_CREDITS', 10));
        Setting::set('instapay_account', env('INSTAPAY_ACCOUNT', 'instapay.egdr@instapay'));
        Setting::set('instapay_phone', env('INSTAPAY_PHONE', '01000000000'));
        $this->command?->info('✓ تم ضبط الإعدادات العامة للمنصة (سعر الصرف 50 ج.م، رصيد البدء المجاني 10 نقاط).');

        // 4. Seed Gateway Templates / Placeholders (Active & Ready to insert keys from dashboard)
        // AI Gateway: Gemini
        Gateway::updateOrCreate(
            ['type' => 'ai', 'driver' => 'gemini'],
            [
                'name' => 'Google Gemini 2.0 / Flash / 3.x',
                'credentials' => [
                    'api_key' => env('GEMINI_API_KEY', config('services.gemini.key', '')),
                ],
                'settings' => [
                    'model' => env('GEMINI_MODEL', config('services.gemini.model', 'gemini-3.1-flash-lite')),
                ],
                'is_active' => true,
                'is_default' => true,
                'sort' => 1,
            ]
        );

        // Payment Gateway: Fawaterak
        Gateway::firstOrCreate(
            ['type' => 'payment', 'driver' => 'fawaterak'],
            [
                'name' => 'فواتيرك — Fawaterak (كروت، محافظ، فوري)',
                'credentials' => [
                    'api_key' => env('FAWATERAK_API_TOKEN', ''),
                ],
                'settings' => [
                    'sandbox' => env('FAWATERAK_SANDBOX', false),
                ],
                'is_active' => true,
                'is_default' => true,
                'sort' => 1,
            ]
        );

        // Payment Gateway: Paymob
        Gateway::firstOrCreate(
            ['type' => 'payment', 'driver' => 'paymob'],
            [
                'name' => 'Paymob (ميزة، فيزا، كروت دولية ومحافظ)',
                'credentials' => [
                    'api_key' => env('PAYMOB_API_KEY', ''),
                    'api_secret' => env('PAYMOB_HMAC_SECRET', ''),
                ],
                'settings' => [
                    'card_integration_id' => env('PAYMOB_CARD_INTEGRATION_ID', 0),
                    'wallet_integration_id' => env('PAYMOB_WALLET_INTEGRATION_ID', 0),
                ],
                'is_active' => true,
                'is_default' => false,
                'sort' => 2,
            ]
        );

        $this->command?->info('✓ تم تجهيز قوالب بوابات الدفع (فواتيرك، Paymob) ومزود الذكاء الاصطناعي (Gemini).');
        $this->command?->info('🎉 اكتمل إعداد قاعدة بيانات المنصة بنجاح!');
    }
}
