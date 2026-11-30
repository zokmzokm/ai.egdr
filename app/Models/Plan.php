<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'price_egp',
        'billing_cycle_days',
        'articles_limit',
        'ai_credits_limit',
        'prompts_limit',
        'projects_limit',
        'features',
        'is_active',
        'sort',
    ];

    protected $casts = [
        'price_egp' => 'integer',
        'billing_cycle_days' => 'integer',
        'articles_limit' => 'integer',
        'ai_credits_limit' => 'integer',
        'prompts_limit' => 'integer',
        'projects_limit' => 'integer',
        'features' => 'array',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Seed or get default plans based on the approved Eyes plan.
     */
    public static function seedDefaultPlans(): void
    {
        $plans = [
            [
                'name' => 'أساسي (Basic)',
                'slug' => 'basic',
                'price_egp' => 99,
                'billing_cycle_days' => 30,
                'articles_limit' => 10,
                'ai_credits_limit' => 100,
                'prompts_limit' => 0,
                'projects_limit' => 1,
                'features' => [
                    'المحرر الذكي وسكور الصدارة',
                    'إعادة صياغة الفقرات بالـ AI',
                    'تحليل منافسي جوجل واستخراج المصطلحات',
                    'مشروع واحد (موقع واحد)',
                ],
                'is_active' => true,
                'sort' => 1,
            ],
            [
                'name' => 'برو (Pro) ⭐ الأكثر طلباً',
                'slug' => 'pro',
                'price_egp' => 249,
                'billing_cycle_days' => 30,
                'articles_limit' => 40,
                'ai_credits_limit' => 500,
                'prompts_limit' => 25,
                'projects_limit' => 3,
                'features' => [
                    'كل مميزات باقة أساسي',
                    'الكاتب الآلي الكامل بضغطة زر',
                    'نشر فوري على WordPress مع Schema JSON-LD',
                    'رصد الاستشهاد في ChatGPT وPerplexity',
                    'الدايرة المقفولة للإصلاح التلقائي',
                    '3 مواقع مسجلة',
                ],
                'is_active' => true,
                'sort' => 2,
            ],
            [
                'name' => 'أعمال ووكالات (Business)',
                'slug' => 'business',
                'price_egp' => 499,
                'billing_cycle_days' => 30,
                'articles_limit' => 150,
                'ai_credits_limit' => 2000,
                'prompts_limit' => 100,
                'projects_limit' => 10,
                'features' => [
                    'كل مميزات باقة برو',
                    '100 سؤال رصد GEO يومياً',
                    '10 مواقع ومدونات متصلة',
                    'توليد ملفات llms.txt لكل موقع',
                    'تقارير White-Label للعملاء',
                    'أولوية الدعم الفني المباشر',
                ],
                'is_active' => true,
                'sort' => 3,
            ],
        ];

        foreach ($plans as $p) {
            static::updateOrCreate(['slug' => $p['slug']], $p);
        }
    }
}
