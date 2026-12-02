<?php

namespace App\Livewire\Articles;

use App\Models\Article;
use App\Models\ArticleVersion;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\SerpSnapshot;
use App\Services\Ai\AiService;
use App\Services\Content\ContentStudioService;
use App\Services\Seo\ArabicTextService;
use App\Services\Seo\SchemaBuilderService;
use App\Services\WordPress\WordPressPublisherService;
use Exception;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ArticleEditor extends Component
{
    #[Locked]
    public ?int $articleId = null;

    #[Locked]
    public int $projectId;

    #[Locked]
    public ?int $keywordId = null;

    public string $title = '';

    public string $slug = '';

    public string $content = '';

    public string $targetKeyword = '';

    // Score & Diagnostics
    public int $score = 0;

    public array $scoreBreakdown = [];

    public array $qualityReport = [];

    public string $briefText = '';

    public string $tone = 'professional';

    public array $competitorTerms = [];

    public array $coveredTerms = [];

    public array $missingTerms = [];

    // Generation / Loading state
    public bool $isGenerating = false;

    public bool $isPublishing = false;

    public ?string $publishedUrl = null;

    public function mount(?int $article = null, ?int $project = null, ?int $keywordId = null, ?int $articleId = null, ?int $projectId = null)
    {
        $resolvedArticleId = $article ?? $articleId;
        $resolvedProjectId = $project ?? $projectId;

        if ($resolvedArticleId) {
            $articleModel = Article::with(['project', 'keyword'])->where('user_id', auth()->id())->findOrFail($resolvedArticleId);
            $this->articleId = $articleModel->id;
            $this->projectId = $articleModel->project_id;
            $this->keywordId = $articleModel->keyword_id;
            $this->title = $articleModel->title;
            $this->slug = $articleModel->slug;
            $this->content = $articleModel->content ?? '';
            $this->score = $articleModel->score;
            $this->scoreBreakdown = $articleModel->score_breakdown ?? [];
            $this->targetKeyword = $articleModel->keyword?->keyword ?? '';
            $this->publishedUrl = $articleModel->wp_post_id ? ($articleModel->project->wp_url.'/'.$articleModel->slug) : null;
        } else {
            $projectModel = Project::where('id', (int) $resolvedProjectId)->where('user_id', auth()->id())->firstOrFail();
            $this->projectId = $projectModel->id;
            $resolvedKeywordId = $keywordId ?? (request()->query('keywordId') ? (int) request()->query('keywordId') : null);
            $this->keywordId = $resolvedKeywordId;

            if ($this->keywordId) {
                $kw = Keyword::where('id', $this->keywordId)->where('project_id', $this->projectId)->first();
                if ($kw) {
                    $this->targetKeyword = $kw->keyword;
                    $this->title = 'دليل شامل عن '.$kw->keyword;
                    $this->slug = Str::slug($kw->keyword, '-', null);
                }
            }
        }

        $this->loadCompetitorTerms();
        $this->recalculateScore();
    }

    public function loadCompetitorTerms()
    {
        if (! $this->keywordId) {
            return;
        }

        $snapshot = SerpSnapshot::where('keyword_id', $this->keywordId)
            ->latest('fetched_at')
            ->with('results')
            ->first();

        if ($snapshot) {
            $allTerms = [];
            foreach ($snapshot->results as $res) {
                foreach ($res->terms ?? [] as $term => $count) {
                    $norm = ArabicTextService::normalize($term);
                    $allTerms[$norm] = ($allTerms[$norm] ?? 0) + $count;
                }
            }
            arsort($allTerms);
            $this->competitorTerms = array_slice($allTerms, 0, 20);
        }
    }

    public function updatedContent()
    {
        $this->recalculateScore();
    }

    public function updatedTitle()
    {
        if (! $this->slug) {
            $this->slug = Str::slug($this->title, '-', null);
        }
        $this->recalculateScore();
    }

    public function recalculateScore()
    {
        $audit = ArabicTextService::auditGeoReadiness($this->content, $this->title, $this->targetKeyword);
        $this->score = $audit['total_score'];
        $this->scoreBreakdown = $audit['checks'];

        // Calculate covered vs missing terms
        $normContent = ArabicTextService::normalize($this->content);
        $this->coveredTerms = [];
        $this->missingTerms = [];

        foreach ($this->competitorTerms as $term => $cnt) {
            if (str_contains($normContent, $term)) {
                $this->coveredTerms[] = $term;
            } else {
                $this->missingTerms[] = $term;
            }
        }

        $project = Project::find($this->projectId);
        if ($project) {
            $this->qualityReport = (new ContentStudioService)->scoreContentQuality(
                $this->title,
                $this->targetKeyword,
                $this->content,
                $project,
                array_keys($this->competitorTerms)
            );
        }
    }

    public function generateBrief(): void
    {
        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();
        $keyword = $this->targetKeyword ?: $this->title ?: $project->name;
        $brief = (new ContentStudioService)->generateBrief($project, $keyword, auth()->user());
        $this->briefText = $brief['brief_text'] ?? '';
    }

    public function saveArticle()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'projectId' => 'required|exists:projects,id',
        ]);

        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();

        $schemaRaw = SchemaBuilderService::buildArticleGraph([
            'title' => $this->title,
            'url' => ($project->wp_url ?: 'https://'.$project->domain).'/'.($this->slug ?: 'article'),
            'site_name' => $project->name,
            'site_url' => $project->domain,
            'niche' => $project->niche ?? 'general',
        ]);
        $schemaJson = json_decode($schemaRaw, true);

        if ($this->articleId) {
            $article = Article::where('id', $this->articleId)->where('user_id', auth()->id())->firstOrFail();
            $article->update([
                'title' => $this->title,
                'slug' => $this->slug ?: Str::slug($this->title, '-', null),
                'content' => $this->content,
                'content_html' => $this->content,
                'score' => $this->score,
                'score_breakdown' => $this->scoreBreakdown,
                'schema_json' => $schemaJson,
            ]);
        } else {
            $article = Article::create([
                'user_id' => auth()->id(),
                'project_id' => $this->projectId,
                'keyword_id' => $this->keywordId,
                'title' => $this->title,
                'slug' => $this->slug ?: Str::slug($this->title, '-', null),
                'content' => $this->content,
                'content_html' => $this->content,
                'status' => 'draft',
                'score' => $this->score,
                'score_breakdown' => $this->scoreBreakdown,
                'schema_json' => $schemaJson,
            ]);
            $this->articleId = $article->id;
        }

        // Save version
        ArticleVersion::create([
            'article_id' => $article->id,
            'content' => $this->content,
            'score' => $this->score,
            'created_by' => 'user',
        ]);

        session()->flash('success', 'تم حفظ المقال والنسخة الاحتياطية بنجاح!');
    }

    /**
     * 1-Click AI Generation: writes comprehensive article formatted for Google SEO & AI Citations.
     */
    public function generateFullArticle()
    {
        $this->validate([
            'targetKeyword' => 'required|string|min:2',
            'projectId' => 'required|exists:projects,id',
        ]);

        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();

        $this->isGenerating = true;

        $termsPrompt = ! empty($this->competitorTerms)
            ? 'المصطلحات والكيانات التي يجب تضمينها بشكل طبيعي: '.implode('، ', array_keys(array_slice($this->competitorTerms, 0, 10)))
            : '';

        $dialectInstruction = $project->dialect === 'egyptian'
            ? 'اكتب بلغة عربية فصحى معاصرة مع لمسة ودية يفهمها القارئ المصري بسهولة، بدون تكلف أو ابتذال.'
            : 'اكتب بلغة عربية فصحى احترافية ومحكمة ومناسبة للجمهور العربي.';

        $nicheInstruction = match ($project->niche ?? 'general') {
            'medical' => 'مجال التخصص: طبي ورعاية صحية وتغذية. التزم بأعلى معايير E-E-A-T الطبية: مصطلحات علمية دقيقة مع تبسيطها، صياغة نصائح استرشادية، إخلاء مسؤولية رصين، والتركيز على موثوقية الرأي الطبي المقتبس.',
            'ecommerce' => 'مجال التخصص: تجارة إلكترونية ومتاجر. ركز على نية الشراء، معايير الاختيار الدقيقة، مقارنات المميزات والأسعار، وإبراز القيمة مقابل السعر.',
            'realestate' => 'مجال التخصص: عقارات واستثمار وتطوير عقاري. ركز على الموقع الجغرافي، تسهيلات السداد، عائد الاستثمار، ومقارنة المطورين والكمبوندات.',
            'legal' => 'مجال التخصص: استشارات وقوانين ومحاماة. ركز على الإجراءات الرسمية، المواد القانونية المنظمة، الحقوق والواجبات، وصياغة وقائية وموثوقة.',
            'tech' => 'مجال التخصص: تقنية وبرمجيات وSaaS. ركز على المواصفات الفنية، الأداء والمقارنات، المعايير التقنية، وملاءمة ملفات llms.txt القياسية.',
            'local_services' => 'مجال التخصص: خدمات محلية وصيانة وتشطيبات. ركز على معايير الجودة، سرعة الاستجابة، خطوات العمل، والنطاق الجغرافي للخدمة.',
            'tourism' => 'مجال التخصص: سياحة وسفر وفنادق. ركز على برامج الرحلات، أفضل أوقات الزيارة، نصائح حقيقية للمسافرين، والتكاليف المتوقعة.',
            'education' => 'مجال التخصص: تعليم وتدريب وكورسات. ركز على المهارات المكتسبة، المنهج الدراسي، المخرجات العملية، والقيمة المهنية.',
            default => 'مجال التخصص: عام ومجلات متخصصة. ركز على الشمولية والموضوعية وجذب القارئ بمعلومات قيمة ومحدثة.',
        };

        $systemPrompt = "أنت خبير سيو ومحرر محتوى أول في منصة Eyes.
هدف المقال: التصدر في محرك بحث جوجل والاستشهاد به في إجابات ChatGPT وPerplexity وClaude.
قواعد هيكلة المقال الإلزامية:
1. الفقرة الأولى (Direct Answer Block): ابدأ مباشرة بفقرة إجابة محددة وموجزة بين 40 إلى 60 كلمة تعرّف وتجيب عن الكلمة المفتاحية مباشرة مع ذكرها بوضوح تام، لأن محركات الذكاء الاصطناعي تقتبسها حرفياً.
2. استخدم عناوين فرعية H2 و H3 بصيغة أسئلة واستفسارات (مثل: ما هو، كيف يتم، ما هي أهم معايير...).
3. استخدم قوائم نقطية أو رقمية (bullet points) للخطوات والمزايا.
4. اذكر حقائق وأرقام ونسب دقيقة لتعزيز موثوقية المقال (E-E-A-T).
5. أضف قسماً للأسئلة الشائعة (FAQ) في نهاية المقال مع إجابات مباشرة ومختصرة.
6. {$dialectInstruction}
7. {$nicheInstruction}
8. اكتب المقال بصيغة HTML جاهزة (استخدم وسوم <p>, <h2>, <h3>, <ul>, <li>, <strong>). لا تكتب وسوم <html> أو <body> أو ```html.";

        $userPrompt = "اكتب مقالاً متكاملاً وافياً حول الكلمة المفتاحية: \"{$this->targetKeyword}\".
{$termsPrompt}
اجعل المقال شاملاً بطول لا يقل عن 800 كلمة ليغطي كافة جوانب الموضوع بدقة.";

        try {
            $res = AiService::executeGeneration(
                prompt: $userPrompt,
                purpose: 'article_generation',
                user: auth()->user(),
                options: [
                    'system_instruction' => $systemPrompt,
                    'temperature' => 0.6,
                    'credits_cost' => 1,
                ]
            );

            $this->content = trim($res['text']);
            $this->recalculateScore();
            $this->saveArticle();

            session()->flash('success', 'تم توليد المقال بنجاح وحساب السكور اللحظي!');
        } catch (Exception $e) {
            session()->flash('error', 'فشل التوليد: '.$e->getMessage());
        } finally {
            $this->isGenerating = false;
        }
    }

    /**
     * 1-Click Publishing to WordPress with Schema injection.
     */
    public function publishToWordPress()
    {
        $this->saveArticle();
        $this->isPublishing = true;

        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();
        $article = Article::where('id', $this->articleId)->where('user_id', auth()->id())->firstOrFail();

        $publisher = new WordPressPublisherService;

        try {
            $result = $publisher->publishArticle($project, $article, 'publish');
            $this->publishedUrl = $result['link'];
            session()->flash('success', "تم نشر المقال بنجاح على WordPress! الرابط: {$result['link']}");
        } catch (Exception $e) {
            session()->flash('error', 'فشل النشر: '.$e->getMessage());
        } finally {
            $this->isPublishing = false;
        }
    }

    public function render()
    {
        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();

        return view('livewire.articles.article-editor', [
            'project' => $project,
        ])->layout('layouts.app', ['title' => 'محرر المقال وسكور الصدارة']);
    }
}
