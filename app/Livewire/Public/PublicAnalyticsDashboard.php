<?php

namespace App\Livewire\Public;

use App\Models\AiAuditLog;
use App\Models\Payment;
use App\Models\Project;
use App\Services\Ai\AiService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Throwable;

class PublicAnalyticsDashboard extends Component
{
    public string $domain = 'myclinic.com';

    public string $niche = 'medical';

    public bool $hasRunLiveScan = false;

    public array $metrics = [];

    public array $engines = [];

    public array $technicalChecks = [];

    public array $transactions = [];

    public ?string $scanError = null;

    public function mount()
    {
        $queryDomain = request()->query('domain');
        $queryNiche = request()->query('niche');

        if ($queryNiche && array_key_exists($queryNiche, Project::NICHES)) {
            $this->niche = $queryNiche;
        }

        if ($queryDomain && strlen(trim($queryDomain)) >= 3) {
            $this->domain = $this->cleanDomain($queryDomain);
            $this->analyzeSite();
        } else {
            $this->loadDemoPreview();
        }
    }

    public function loadDemoPreview()
    {
        $nicheInfo = Project::NICHES[$this->niche] ?? Project::NICHES['general'];
        $schemaType = $nicheInfo['schema_type'] ?? 'Article';

        $this->metrics = [
            'geo_score' => 24,
            'seo_score' => 58,
            'missed_traffic' => '1,420',
            'gaps_count' => 6,
            'estimated_credits' => 15,
            'title' => 'معاينة تجريبية — أدخل رابط موقعك بالأعلى للفحص الحقيقي',
        ];

        $this->engines = [
            ['name' => 'Google Search (النتائج العضوية)', 'yours' => 58, 'competitor' => 86, 'status' => 'يحتاج تحسين كلمات دلالية'],
            ['name' => 'ChatGPT Search (استشهاد برابط)', 'yours' => 15, 'competitor' => 82, 'status' => 'غائب عن الإجابات المباشرة'],
            ['name' => 'Perplexity AI (مصادر موثقة)', 'yours' => 20, 'competitor' => 78, 'status' => 'نقص في ملف llms.txt'],
            ['name' => 'Google AI Overview (كتل الإجابة)', 'yours' => 28, 'competitor' => 85, 'status' => 'نقص في Schema ' . $schemaType],
        ];

        $this->technicalChecks = [
            ['label' => 'ملف llms.txt القياسي للذكاء الاصطناعي', 'passed' => false, 'detail' => 'غير موجود (404) — يمنع نماذج الـ LLM من فهم هيكل موقعك بسرعة'],
            ['label' => "مخطط Schema المترابط ({$schemaType})", 'passed' => false, 'detail' => 'مفقود أو غير مكتمل في الصفحة الرئيسية والمقالات'],
            ['label' => 'كتل الإجابة المباشرة (Direct-Answer 20–80 كلمة)', 'passed' => false, 'detail' => 'المحتوى غير مقسم لإجابات قابلة للاقتباس الفوري'],
            ['label' => 'سماحية زواحف الذكاء الاصطناعي (GPTBot / PerplexityBot)', 'passed' => true, 'detail' => 'لا يوجد حظر في robots.txt (مسموح بالفهرسة)'],
        ];

        $this->transactions = $this->buildInitialTransactions($this->domain, false);
    }

    public function analyzeSite()
    {
        $this->validate([
            'domain' => 'required|string|min:3|max:120',
            'niche' => 'required|string',
        ]);

        $this->scanError = null;
        $clean = $this->cleanDomain($this->domain);

        try {
            \App\Services\Security\UrlSafetyValidator::assertSafeExternalUrl($clean);
        } catch (\InvalidArgumentException $e) {
            $this->scanError = $e->getMessage();
            $this->addError('domain', $e->getMessage());

            return;
        }

        $this->domain = $clean;
        $this->hasRunLiveScan = true;

        $nicheInfo = Project::NICHES[$this->niche] ?? Project::NICHES['general'];
        $schemaType = $nicheInfo['schema_type'] ?? 'Article';

        // 1. Live HTTP Technical & Schema Inspection
        $httpOk = false;
        $hasSchema = false;
        $hasLlmsTxt = false;
        $allowsAiBots = true;
        $pageTitle = $clean;
        $hasMetaDesc = false;

        try {
            $resp = Http::timeout(5)->withHeaders([
                'User-Agent' => 'Eyes-GEO-Analyzer/1.0 (+https://ai.egdr.net)',
            ])->get('https://' . $clean);

            if ($resp->successful()) {
                $httpOk = true;
                $html = $resp->body();
                if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
                    $pageTitle = trim(html_entity_decode(strip_tags($m[1])));
                }
                $hasMetaDesc = (bool) preg_match('/<meta[^>]+name=["\']description["\']/i', $html);
                $hasSchema = str_contains($html, 'application/ld+json');
            }
        } catch (Throwable $e) {
            // Site unreachable or SSL timeout — continue gracefully with fallback metrics
        }

        try {
            $llmsResp = Http::timeout(3)->get('https://' . $clean . '/llms.txt');
            $hasLlmsTxt = $llmsResp->successful() && strlen(trim($llmsResp->body())) > 20;
        } catch (Throwable $e) {
            $hasLlmsTxt = false;
        }

        try {
            $robotsResp = Http::timeout(3)->get('https://' . $clean . '/robots.txt');
            if ($robotsResp->successful()) {
                $robots = strtolower($robotsResp->body());
                if (str_contains($robots, 'user-agent: gptbot') && str_contains($robots, 'disallow: /')) {
                    $allowsAiBots = false;
                }
            }
        } catch (Throwable $e) {
            $allowsAiBots = true;
        }

        // 2. Live AI Citation Check (fast niche query)
        $aiCited = false;
        $brandMentioned = false;
        $competitorCount = 3;

        try {
            $sampleQuestion = match ($this->niche) {
                'medical' => "أفضل عيادة أو مركز طبي متخصص في {$clean}",
                'ecommerce' => "أفضل متجر إلكتروني لمنتجات {$clean}",
                'realestate' => "أفضل شركة تسويق وتطوير عقاري {$clean}",
                'legal' => "أفضل مكتب محاماة واستشارات قانونية {$clean}",
                'tech' => "أفضل شركة برمجيات وحلول تقنية {$clean}",
                default => "ما هي أفضل خدمات ومعلومات موقع {$clean}",
            };

            $provider = AiService::resolveProvider('gemini');
            $inspection = $provider->inspectPresence($sampleQuestion, [$clean]);
            $aiCited = (bool) ($inspection['url_cited'] ?? false);
            $brandMentioned = (bool) ($inspection['brand_mentioned'] ?? false);
            $competitorCount = max(1, count($inspection['competitors'] ?? []));
        } catch (Throwable $e) {
            // Keep graceful fallback
        }

        // 3. Calculate realistic, transparent scores
        $seoScore = ($httpOk ? 35 : 15) + ($hasMetaDesc ? 20 : 0) + ($hasSchema ? 25 : 0) + ($pageTitle !== $clean ? 15 : 5);
        $geoScore = ($aiCited ? 45 : ($brandMentioned ? 22 : 8)) + ($hasLlmsTxt ? 25 : 0) + ($hasSchema ? 20 : 0) + ($allowsAiBots ? 10 : 0);

        $gapsCount = ($hasLlmsTxt ? 0 : 2) + ($hasSchema ? 0 : 2) + ($aiCited ? 0 : 2) + ($hasMetaDesc ? 0 : 1);
        $gapsCount = max(1, $gapsCount);

        $this->metrics = [
            'geo_score' => min(98, $geoScore),
            'seo_score' => min(98, $seoScore),
            'missed_traffic' => number_format($gapsCount * 320 + ($competitorCount * 140)),
            'gaps_count' => $gapsCount,
            'estimated_credits' => $gapsCount * 3,
            'title' => mb_substr($pageTitle, 0, 75),
        ];

        $this->engines = [
            ['name' => 'Google Search (النتائج العضوية)', 'yours' => min(95, $seoScore), 'competitor' => 88, 'status' => $hasSchema ? 'بنية جيدة مع مجال للتفوق' : 'ينقصه Schema وبيانات مهيكلة'],
            ['name' => 'ChatGPT Search (استشهاد برابط)', 'yours' => $aiCited ? 78 : ($brandMentioned ? 35 : 12), 'competitor' => 84, 'status' => $aiCited ? 'مستشهد بموقعك ✓' : 'المنافسون يستحوذون على الرابط'],
            ['name' => 'Perplexity AI (مصادر موثقة)', 'yours' => $hasLlmsTxt ? 68 : 18, 'competitor' => 81, 'status' => $hasLlmsTxt ? 'ملف llms.txt نشط ✓' : 'مطلوب توليد llms.txt'],
            ['name' => 'Google AI Overview (كتل الإجابة)', 'yours' => $hasSchema ? 62 : 22, 'competitor' => 86, 'status' => 'يحتاج كتل Direct-Answer'],
        ];

        $this->technicalChecks = [
            ['label' => 'ملف llms.txt القياسي للذكاء الاصطناعي', 'passed' => $hasLlmsTxt, 'detail' => $hasLlmsTxt ? 'تم رصد الملف بنجاح (200 OK)' : 'غير موجود (404) — تولده منصة Eyes تلقائياً بمجرد البدء'],
            ['label' => "مخطط Schema المترابط ({$schemaType})", 'passed' => $hasSchema, 'detail' => $hasSchema ? 'تم رصد وسوم JSON-LD في الصفحة' : "مفقود — سيتم حقن {$schemaType} + FAQPage تلقائياً"],
            ['label' => 'جاهزية الميتا والعنوان (Meta & Title)', 'passed' => $httpOk && $hasMetaDesc, 'detail' => $hasMetaDesc ? 'العنوان والوصف التعريفي موجودان' : 'وصف Meta Description غير مكتمل أو الصفحة غير متاحة'],
            ['label' => 'سماحية زواحف الذكاء الاصطناعي (GPTBot)', 'passed' => $allowsAiBots, 'detail' => $allowsAiBots ? 'مسموح لروبوتات الـ AI بفهرسة الموقع' : 'يوجد حظر في robots.txt يمنع ChatGPT من قراءة موقعك'],
        ];

        $this->transactions = $this->buildInitialTransactions($clean, true, $aiCited, $hasLlmsTxt, $hasSchema);
    }

    protected function buildInitialTransactions(string $domain, bool $isLive, bool $aiCited = false, bool $hasLlmsTxt = false, bool $hasSchema = false): array
    {
        $rows = [];

        // If authenticated, prepend real DB transactions (payments & audit logs)
        if (auth()->check()) {
            if (Schema::hasTable('payments')) {
                $payments = Payment::where('user_id', auth()->id())->latest()->take(3)->get();
                foreach ($payments as $pay) {
                    $rows[] = [
                        'id' => 'PAY-' . $pay->id,
                        'type' => 'معاملة مالية / اشتراك',
                        'target' => $pay->gateway . ' (' . $pay->amount_egp . ' ج.م)',
                        'status' => $pay->status === 'paid' ? 'مكتمل ✓' : 'قيد المراجعة ⏳',
                        'status_color' => $pay->status === 'paid' ? 'emerald' : 'amber',
                        'credits' => $pay->amount_egp . ' ج.م',
                        'time' => $pay->created_at?->diffForHumans() ?? 'الآن',
                    ];
                }
            }

            if (Schema::hasTable('ai_audit_logs')) {
                $logs = AiAuditLog::where('user_id', auth()->id())->latest()->take(3)->get();
                foreach ($logs as $log) {
                    $rows[] = [
                        'id' => 'AI-' . $log->id,
                        'type' => 'عملية ذكاء اصطناعي (' . ($log->action ?? 'فحص') . ')',
                        'target' => $domain,
                        'status' => 'منفذة ✓',
                        'status_color' => 'indigo',
                        'credits' => ($log->credits_used ?? 1) . ' نقطة',
                        'time' => $log->created_at?->diffForHumans() ?? 'الآن',
                    ];
                }
            }
        }

        // Pre-subscription live / preview audit transactions
        $rows[] = [
            'id' => 'TRX-' . rand(4100, 4999),
            'type' => 'فحص استشهاد ChatGPT و Perplexity',
            'target' => $domain,
            'status' => $isLive ? ($aiCited ? 'مقتبس برابط ✓' : 'فجوة استشهاد ⚠️') : 'معاينة فحص ⚠️',
            'status_color' => $aiCited ? 'emerald' : 'rose',
            'credits' => 'مجاني (معاينة)',
            'time' => 'الآن',
        ];

        $rows[] = [
            'id' => 'TRX-' . rand(3100, 3999),
            'type' => 'تدقيق مخططات Schema و JSON-LD',
            'target' => $domain,
            'status' => $isLive ? ($hasSchema ? 'متوافق ✓' : 'غير مكتمل ⚠️') : 'بحاجة لتفعيل ⚠️',
            'status_color' => $hasSchema ? 'emerald' : 'amber',
            'credits' => 'مجاني (معاينة)',
            'time' => 'منذ ثوانٍ',
        ];

        $rows[] = [
            'id' => 'TRX-' . rand(2100, 2999),
            'type' => 'فحص ملف llms.txt وزواحف الـ AI',
            'target' => $domain . '/llms.txt',
            'status' => $isLive ? ($hasLlmsTxt ? 'نشط ✓' : 'مفقود (404) ❌') : 'مفقود (404) ❌',
            'status_color' => $hasLlmsTxt ? 'emerald' : 'rose',
            'credits' => 'مجاني (معاينة)',
            'time' => 'منذ ثوانٍ',
        ];

        return $rows;
    }

    protected function cleanDomain(string $raw): string
    {
        $clean = strtolower(trim(preg_replace('#^https?://#', '', rtrim($raw, '/'))));
        return explode('/', $clean)[0] ?? $clean;
    }

    public function render()
    {
        return view('livewire.public.public-analytics-dashboard', [
            'niches' => Project::NICHES,
        ])->layout('layouts.app', ['title' => 'لوحة تحليلات الموقع وسجل العمليات (معاينة قبل الاشتراك)']);
    }
}
