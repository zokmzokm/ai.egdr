<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    public const NICHES = [
        'medical' => [
            'name' => 'طبي ورعاية صحية وتغذية',
            'icon' => '🩺',
            'desc' => 'معايير E-E-A-T الطبية ومخططات MedicalWebPage للعيادات والأطباء',
            'schema_type' => 'MedicalWebPage',
        ],
        'ecommerce' => [
            'name' => 'متاجر وتجارة إلكترونية',
            'icon' => '🛒',
            'desc' => 'نية الشراء ومقارنات الأسعار ومخططات Product وOffers',
            'schema_type' => 'Product',
        ],
        'realestate' => [
            'name' => 'عقارات وتطوير ومقاولات',
            'icon' => '🏢',
            'desc' => 'أنظمة السداد ومخططات RealEstate وLocalBusiness',
            'schema_type' => 'RealEstateListing',
        ],
        'legal' => [
            'name' => 'قانون ومحاماة واستشارات',
            'icon' => '⚖️',
            'desc' => 'المواد القانونية والاستشارات ومخططات LegalService',
            'schema_type' => 'LegalService',
        ],
        'tech' => [
            'name' => 'برمجيات وتقنية وSaaS',
            'icon' => '💻',
            'desc' => 'المواصفات التقنية والمقارنات ومخططات TechArticle وllms.txt',
            'schema_type' => 'TechArticle',
        ],
        'local_services' => [
            'name' => 'خدمات محلية وصيانة وتشطيبات',
            'icon' => '🔧',
            'desc' => 'الخدمات المنزلية والنطاق الجغرافي ومخططات LocalBusiness',
            'schema_type' => 'LocalBusiness',
        ],
        'tourism' => [
            'name' => 'سياحة وسفر وحجوزات وفنادق',
            'icon' => '✈️',
            'desc' => 'برامج الرحلات والمعالم ومخططات TouristAttraction',
            'schema_type' => 'TouristAttraction',
        ],
        'education' => [
            'name' => 'تعليم وتدريب وكورسات',
            'icon' => '🎓',
            'desc' => 'المناهج والدورات ومخططات Course وEducationalOrganization',
            'schema_type' => 'Course',
        ],
        'general' => [
            'name' => 'عام / مدونات ومجلات إخبارية',
            'icon' => '🌐',
            'desc' => 'المقالات الشاملة ومخططات Article وNewsArticle القياسية',
            'schema_type' => 'Article',
        ],
    ];

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'niche',
        'brand_names',
        'default_location_code',
        'wp_url',
        'wp_username',
        'wp_app_password',
        'dialect',
    ];

    protected $casts = [
        'brand_names' => 'array',
        'default_location_code' => 'integer',
        'wp_app_password' => 'encrypted',
    ];

    public function getNicheLabelAttribute(): string
    {
        return self::NICHES[$this->niche]['name'] ?? 'عام / مدونات ومجلات';
    }

    public function getNicheIconAttribute(): string
    {
        return self::NICHES[$this->niche]['icon'] ?? '🌐';
    }

    public function getNicheConfigAttribute(): array
    {
        return self::NICHES[$this->niche] ?? self::NICHES['general'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(Keyword::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function rankSnapshots(): HasMany
    {
        return $this->hasMany(RankSnapshot::class)->latest('checked_at');
    }
}
