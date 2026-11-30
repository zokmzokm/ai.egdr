<?php

namespace Tests\Unit;

use App\Services\Seo\ArabicTextService;
use App\Services\Seo\SchemaBuilderService;
use PHPUnit\Framework\TestCase;

class ArabicTextServiceTest extends TestCase
{
    public function test_normalizes_arabic_text_properly(): void
    {
        $raw = "أَفْضَلُ عِيَادَةِ تَخْسِيسٍ فِي مِصْرَ كَـــــاتِبٌ";
        $normalized = ArabicTextService::normalize($raw);

        // Should strip tashkeel, normalize alef, tatweel, etc.
        $this->assertEquals("افضل عياده تخسيس في مصر كاتب", $normalized);
    }

    public function test_calculates_keyword_density(): void
    {
        $content = "تعتبر هذه العيادة أفضل عيادة تخسيس في مصر. إذا كنت تبحث عن أفضل عيادة تخسيس فنحن هنا.";
        $result = ArabicTextService::calculateDensity($content, "أفضل عيادة تخسيس");

        $this->assertEquals(2, $result['count']);
        $this->assertGreaterThan(0, $result['density']);
    }

    public function test_geo_readiness_audit(): void
    {
        $html = "
            <p>أفضل عيادة تخسيس في القاهرة تقدم برامج تغذية علاجية متكاملة تساعدك على خسارة الوزن بأمان وبأحدث الأجهزة وبمتابعة طبية دقيقة.</p>
            <h2>ما هي معايير اختيار أفضل عيادة تخسيس؟</h2>
            <p>تعتمد على كفاءة الفريق الطبي والنتائج الموثقة لأكثر من 500 مريض.</p>
            <h3>كيف يتم تحديد البرنامج الغذائي المناسب؟</h3>
            <ul>
                <li>فحص قياس مكونات الجسم InBody</li>
                <li>تحاليل الغدة وصورة الدم الكاملة</li>
            </ul>
        ";

        $audit = ArabicTextService::auditGeoReadiness($html, "دليلك لاختيار أفضل عيادة تخسيس في مصر", "أفضل عيادة تخسيس");

        $this->assertGreaterThanOrEqual(60, $audit['total_score']);
        $this->assertTrue($audit['checks']['keyword_in_title']['passed']);
        $this->assertTrue($audit['checks']['direct_answer_block']['passed']);
        $this->assertTrue($audit['checks']['question_headings']['passed']);
        $this->assertTrue($audit['checks']['structured_lists']['passed']);
        $this->assertTrue($audit['checks']['factual_density']['passed']);
    }

    public function test_schema_builder_outputs_valid_json_ld(): void
    {
        $schema = SchemaBuilderService::buildArticleGraph([
            'title' => 'علاج السمنة الموضعية',
            'url' => 'https://example.com/article-1',
            'site_name' => 'عيادات النور',
            'site_url' => 'https://example.com',
            'faqs' => [
                ['question' => 'هل الجلسات مؤلمة؟', 'answer' => 'الجلسات آمنة تماماً ولا تسبب أي ألم.'],
            ],
        ]);

        $decoded = json_decode($schema, true);
        $this->assertIsArray($decoded);
        $this->assertEquals('https://schema.org', $decoded['@context']);
        $this->assertCount(4, $decoded['@graph']); // Org + Person + Article + FAQPage
    }
}
