<?php

namespace App\Services\Seo;

use App\Models\Project;
use App\Models\TechnicalAudit;
use App\Services\Security\UrlSafetyValidator;
use Illuminate\Support\Facades\Http;
use Throwable;

class TechnicalSeoAuditorService
{
    /**
     * Run a comprehensive SSRF-protected technical SEO audit for a project URL or domain.
     */
    public function auditProject(Project $project, ?int $userId = null): TechnicalAudit
    {
        $safeUrl = UrlSafetyValidator::assertSafeExternalUrl($project->domain);
        $issues = [];
        $passedChecks = 0;
        $totalChecks = 8;
        $statusCode = 0;

        try {
            $response = Http::timeout(8)
                ->withHeaders(['User-Agent' => 'Eyes-Technical-Auditor/1.0 (+https://ai.egdr.net)'])
                ->get($safeUrl);
            $statusCode = $response->status();
            $html = $response->successful() ? $response->body() : '';
        } catch (Throwable $e) {
            return TechnicalAudit::create([
                'project_id' => $project->id,
                'user_id' => $userId ?? $project->user_id,
                'target_url' => $safeUrl,
                'score' => 0,
                'summary' => ['http_status' => 0, 'error' => $e->getMessage()],
                'issues' => [[
                    'code' => 'unreachable',
                    'priority' => 'high',
                    'title' => 'الموقع غير قابل للوصول',
                    'evidence' => $e->getMessage(),
                    'fix' => 'تحقق من إعدادات DNS وشهادة SSL واستضافة الموقع.',
                ]],
                'status' => 'failed',
                'audited_at' => now(),
            ]);
        }

        // 1. HTTP Status & HTTPS
        if ($statusCode >= 200 && $statusCode < 300 && str_starts_with($safeUrl, 'https://')) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'http_status',
                'priority' => 'high',
                'title' => 'مشكلة في رمز الاستجابة أو HTTPS',
                'evidence' => "HTTP {$statusCode} على {$safeUrl}",
                'fix' => 'فعّل شهادة SSL وتأكد أن الصفحة الرئيسية ترجع 200 OK.',
            ];
        }

        // 2. Title Tag
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m) && mb_strlen(trim(strip_tags($m[1]))) >= 10) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'missing_title',
                'priority' => 'high',
                'title' => 'وسم Title مفقود أو قصير جداً',
                'evidence' => 'لم يُعثر على عنوان صفحة كافٍ (≥ 10 أحرف).',
                'fix' => 'أضف وسم <title> واضحاً بطول 45-60 حرفاً يحتوي الكلمة المفتاحية.',
            ];
        }

        // 3. Meta Description
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]*content=["\']([^"\']+)["\']/i', $html)) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'missing_meta_description',
                'priority' => 'medium',
                'title' => 'وصف Meta Description مفقود',
                'evidence' => 'غياب وسم meta description في <head>.',
                'fix' => 'أضف وصفاً جذاباً بطول 130-155 حرفاً لزيادة نسبة النقر CTR.',
            ];
        }

        // 4. Canonical Tag
        if (preg_match('/<link[^>]+rel=["\']canonical["\']/i', $html)) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'missing_canonical',
                'priority' => 'medium',
                'title' => 'وسم Canonical مفقود',
                'evidence' => 'لا يوجد link rel="canonical" في الصفحة.',
                'fix' => 'أضف رابط canonical لتفادي تكرار الفهرسة.',
            ];
        }

        // 5. H1 Structure
        preg_match_all('/<h1\b/i', $html, $h1Matches);
        if (count($h1Matches[0] ?? []) === 1) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'h1_structure',
                'priority' => 'medium',
                'title' => 'بنية العنوان الرئيسي H1 غير مثالية',
                'evidence' => 'عدد وسوم H1 المرصودة: '.count($h1Matches[0] ?? []),
                'fix' => 'استخدم وسم H1 واحداً فقط في الصفحة يعبر عن الموضوع الأساسي.',
            ];
        }

        // 6. Structured Data (JSON-LD)
        if (str_contains($html, 'application/ld+json')) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'missing_schema',
                'priority' => 'high',
                'title' => 'البيانات المهيكلة Schema JSON-LD مفقودة',
                'evidence' => 'لا يوجد script type="application/ld+json".',
                'fix' => 'انسخ كود Schema الجاهز من لوحة المشروع وأضفه داخل <head>.',
            ];
        }

        // 7. Image Alt Attributes
        preg_match_all('/<img\b[^>]*>/i', $html, $imgMatches);
        $missingAlt = 0;
        foreach ($imgMatches[0] ?? [] as $imgTag) {
            if (! preg_match('/\balt=["\'][^"\']+["\']/i', $imgTag)) {
                $missingAlt++;
            }
        }
        if ($missingAlt === 0) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'missing_image_alt',
                'priority' => 'low',
                'title' => 'صور بدون نص بديل (Alt Text)',
                'evidence' => "{$missingAlt} صورة بدون وصف alt.",
                'fix' => 'أضف سمة alt وصفية لكل صورة لتحسين سيو الصور والوصول.',
            ];
        }

        // 8. Robots.txt & Sitemap.xml
        $hasRobots = false;
        try {
            $base = rtrim($safeUrl, '/');
            $robotsResp = Http::timeout(4)->get($base.'/robots.txt');
            $hasRobots = $robotsResp->successful();
        } catch (Throwable $e) {
            $hasRobots = false;
        }
        if ($hasRobots) {
            $passedChecks++;
        } else {
            $issues[] = [
                'code' => 'missing_robots',
                'priority' => 'low',
                'title' => 'ملف robots.txt غير متاح',
                'evidence' => 'تعذر الوصول إلى /robots.txt.',
                'fix' => 'أنشئ ملف robots.txt وأشر فيه إلى رابط sitemap.xml.',
            ];
        }

        $score = (int) round(($passedChecks / $totalChecks) * 100);

        return TechnicalAudit::create([
            'project_id' => $project->id,
            'user_id' => $userId ?? $project->user_id,
            'target_url' => $safeUrl,
            'score' => $score,
            'summary' => [
                'http_status' => $statusCode,
                'passed_checks' => $passedChecks,
                'total_checks' => $totalChecks,
                'issues_count' => count($issues),
            ],
            'issues' => $issues,
            'status' => 'completed',
            'audited_at' => now(),
        ]);
    }
}
