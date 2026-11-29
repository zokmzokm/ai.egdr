# 📋 خطة تنفيذ منصة «Eyes — آيز» (سابقاً مذكور)
> **النسخة:** 1.2 المحدثة — **التاريخ:** 30 نوفمبر 2026
> **الريبو:** `https://github.com/zokmzokm/ai.egdr` — **الدومين التجريبي:** `ai.egdr.net`
> **الستاك:** Laravel 12+ Full-Stack + MySQL — **الاستضافة:** هوست مشترك (cPanel) قائم ✅
> **طريقة الاستخدام:** بعد تنفيذ أي مهمة واختبارها غيّر `[ ]` إلى `[x]`. ممنوع بدء مرحلة جديدة قبل تحقق «معيار القبول» للمرحلة السابقة.
> **تحديثات v1.2:** اعتماد الهوية الجديدة «Eyes» — إضافة `->runInBackground()` للطوابير لتفادي تجميد الـScheduler — تثبيت سعر الصرف التاريخي في `ai_calls` — تحسينات الفهرسة العربية بـ`ngram` — حماية الأداة المجانية بـTurnstile.

---

## 1) هوية المشروع

| البند | القيمة |
|---|---|
| الاسم | Eyes — آيز (عينك الذكية على صدارة البحث وإجابات الذكاء الاصطناعي) |
| الجملة البيعية | منصة عربية واحدة: من الكلمة المفتاحية لمقال يتصدر جوجل ويُستشهد به كمصدر في إجابات ChatGPT وPerplexity — كتابة، نشر، قياس، وإصلاح تلقائي |
| الشعار بالإنجليزية | **Eyes** — Write, Rank & Be Cited by AI |
| الجمهور | المدونون، الفريلانسرز، أصحاب المواقع والمتاجر والعيادات، ووكالات التسويق في مصر والوطن العربي |
| العملة والتسعير | جنيه مصري — دفع محلي (كروت، محافظ، InstaPay، Fawry) |
| الدومين | البداية: `ai.egdr.net` على الهوست الحالي — عند الإطلاق الرسمي: دومين مستقل خاص بالبراند |
| مستودع الكود | `https://github.com/zokmzokm/ai.egdr` |

### الفارق عن المنافسين
| الأداة | بتقدم إيه | بتقف فين |
|---|---|---|
| GuinRank | تحسين محتوى SEO + أدوات تقليدية | جوجل القديم فقط — اشتراك دولاري |
| Otterly / Profound | رصد الظهور في محركات الذكاء الاصطناعي | تقارير فقط — إنجليزي — أسعار مرتفعة (29$–499$) |
| **Eyes (آيز)** | **الدايرة المقفولة الكاملة:** اكتب ← انشر على WordPress ← قِس ترتيبك واستشهاد الـ AI ← أصلح الفجوات تلقائياً | عربي/مصري + دفع محلي بالجنيه + تنفيذ عملي مباشر |

---

## 2) الستاك والبيئة

| الطبقة | الاختيار |
|---|---|
| اللغة | PHP 8.3+ (متاح على الهوست ✅) |
| الإطار | Laravel 12+ (أحدث إصدار مستقر) |
| الواجهات | Livewire 3 + Alpine.js 3 + Tailwind CSS 4 (RTL كامل) |
| المحرر | TipTap داخل Livewire |
| قاعدة البيانات | MySQL 8 / MariaDB 10.6+ — Full-text مع مُحلل `ngram` للغة العربية |
| الطوابير | Database Queue Driver — تُشغَّل عبر الـScheduler كـ Background Task |
| الجدولة | Laravel Scheduler عبر Cron واحد كل دقيقة |
| الاختبارات | Pest PHP |
| الأصول (Assets) | بناء محلي عبر Vite (`npm run build`) ورفع ناتج `public/build` (لا حاجة لـ Node على السيرفر) |
| SSH | متاح ✅ — Composer وArtisan يُنفَّذان مباشرة |
| SSL | AutoSSL / Let's Encrypt مجاني من cPanel |
| النسخ الاحتياطي | يومي إلى تخزين S3 خارجي (Wasabi / Backblaze B2) |

### 2.1 معمارية النشر على cPanel
```
/home/USERNAME/eyes/           ← التطبيق كامل (خارج جذر الويب — حماية قصوى لملف .env)
/home/USERNAME/eyes/public/    ← Document Root الخاص بـ ai.egdr.net يتوجّه هنا
```
- الساب دومين من cPanel: Document Root = مسار `public` حصراً.
- الـ Cron الوحيد في cPanel:
```bash
* * * * * cd /home/USERNAME/eyes && /usr/local/bin/ea-php83 artisan schedule:run >> /dev/null 2>&1
```
- داخل `routes/console.php` يُجدول عامل الطابور بخاصية `runInBackground()`:
```php
Schedule::command('queue:work --stop-when-empty --max-time=50')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
```
- جميع العمليات الخارجية الثقيلة (استدعاءات AI / جلب SERP / فحص الروابط والنشر) **داخل الطابور وجوباً** ليبقى زمن استجابة المتصفح لحظياً وتُحدَّث الواجهة بـ Livewire Polling.

---

## 3) خريطة المراحل (لوحة التقدم)

| المرحلة | المدة | الهدف | الحالة |
|---|---|---|---|
| 0 — التأسيس والنشر على الهوست | الأسبوع 1 | بنية + بوابات مرنة + نشر Coming Soon بـ SSL | ⬜ |
| 1 — المُحسِّن اللحظي + الدفع | الأسابيع 2–4 | تدفق مالي مبكر (اشتراكات بالجنيه) | ⬜ |
| 2 — الكاتب الذكي + نشر WordPress | الأسابيع 5–6 | مقال كامل ونشر بضغطة زر مع Schema | ⬜ |
| 3 — رصد وتصليح GEO (الدايرة المقفولة) | الأسابيع 7–9 | الميزة التنافسية الحصرية | ⬜ |
| 4 — مراقبة الترتيب + الإصلاح الذاتي | الأسابيع 10–11 | استقرار المنصة واكتمال الدورة | ⬜ |
| الإطلاق والتسويق | مستمر من الأسبوع 4 | عملاء دافعون وتوسّع | ⬜ |

> الحالات: ⬜ لم تبدأ — 🟨 جارية — ✅ مكتملة ومقبولة

---

## 4) المعمارية الأساسية (Core Architecture)

### 4.1 عقود البوابات المرنة (تتبدل بالكامل من لوحة الأدمن)
| العقد | التنفيذات المدعومة | ملاحظات |
|---|---|---|
| `App\Contracts\AiProvider` | Gemini Flash / DeepSeek / OpenAI | الموديل والتكلفة لكل توكن محددة من اللوحة |
| `App\Contracts\SerpProvider` | DataForSEO (أساسي) / SerpAPI (احتياطي) | كاش مشترك 24 ساعة لكل كلمة توفيراً للنفقات |
| `App\Contracts\PaymentGateway` | Paymob (كروت+محافظ) / Fawry / InstaPay يدوي | Webhook مؤمّن بـ HMAC والتأكد من Idempotency |
| `App\Contracts\MessagingGateway` | WhatsApp Cloud API / SMS / Email | إشعارات للمشتركين بتقارير الأداء والتجديد |

### 4.2 القواعد الذهبية
1. جميع بيانات الاعتماد والمفاتيح مشفرة بـ `encrypted` cast في جدول `gateways` — منع تسريب أي مفاتيح في الكود أو Git نهائياً.
2. **كل استدعاء خارجي يُسجّل في `ai_calls` مع تثبيت سعر الصرف التاريخي لحظة الطلب**.
3. التحقق من الكوتة والرصيد قبل أي استدعاء مكلف عبر `QuotaService` موحد.
4. عزل كامل للبيانات عبر Laravel Policies و Global Scopes على `user_id`.
5. حماية الأداة المجانية بـ Cloudflare Turnstile وتحديد معدل استدعاء صارم.

---

## 5) قاعدة البيانات (Database Schema)

| الجدول | الأعمدة الأساسية | الملاحظات التقنية |
|---|---|---|
| `users` | phone, is_admin, ai_credits_balance, locale, google_id, avatar | دعم Google Socialite لتقليل عقبة التسجيل |
| `plans` | name, slug, price_egp, billing_cycle_days, articles_limit, ai_credits_limit, prompts_limit, projects_limit, features(json), is_active, sort | باقات شهرية بالجنيه |
| `subscriptions` | user_id, plan_id, status(active/grace/expired/canceled), starts_at, ends_at, auto_renew, canceled_at | متابعة دورة حياة الاشتراك |
| `payments` | user_id, subscription_id, gateway, gateway_ref, amount_egp, type(subscription/credits), status(pending/paid/failed/refunded), meta(json), paid_at | سجل العمليات المالية |
| `credit_transactions` | user_id, delta, reason, balance_after, ref_type, ref_id | شحن واستهلاك رصيد الـ AI |
| `coupons` | code, type(percent/fixed), value, max_uses, used, plan_id, expires_at | قسائم الخصم |
| `projects` | user_id, name, domain, brand_names(json), default_location_code, wp_url, wp_username, wp_app_password(encrypted), dialect(fusha/egyptian) | موقع العميل وحساب ووردبريس |
| `keywords` | project_id, keyword, location_code, language_code, last_checked_at | الكلمات المستهدفة |
| `serp_snapshots` | keyword_id, provider, raw(json), ai_overview(json), fetched_at | لقطات نتائج البحث مع كاش 24 ساعة |
| `serp_results` | serp_snapshot_id, position, url, domain, title, headings(json), terms(json), faq(json), word_count | تحليل صفحات المنافسين العشرة الأولى |
| `articles` | user_id, project_id, keyword_id, title, slug, content, content_html, status(draft/review/scheduled/published), score, score_breakdown(json), schema_json, wp_post_id, scheduled_at, published_at | المقالات المنشأة والمحسنة |
| `article_versions` | article_id, content, score, created_by(user/ai) | تاريخ النسخ التلقائي |
| `ai_calls` | user_id, provider, model, purpose, input_tokens, output_tokens, cost_usd, cost_egp, exchange_rate, duration_ms, status, error | سجل التدقيق المالي لحظة بلحظة |
| `prompts` | project_id, question, engines(json), frequency(daily/weekly), is_active | أسئلة الرصد على محركات الذكاء الاصطناعي |
| `prompt_runs` | prompt_id, engine, answer, brand_mentioned(bool), url_cited(bool), citation_url, competitors(json), ai_call_id, run_at | رصد الظهور الدقيق ورابط الاستشهاد |
| `geo_fixes` | project_id, prompt_run_id, article_id, status(detected/generated/published/retested/closed), before(json), after(json), published_at, retested_at | دورة الإصلاح التلقائي قبل/بعد |
| `rank_checks` | keyword_id, position, url, previous_position, delta, checked_at | رصد ترتيب جوجل اليومي |
| `gateways` | type(ai/serp/payment/messaging), name, driver, credentials(encrypted json), settings(json), is_active, is_default, sort | البوابات المدارة برمجياً |
| `settings` | key, value | الإعدادات العامة وسعر الصرف المعتمد |
| `ledger` | type(revenue/expense), source(subscription/credits/api_cost/server/other), amount_egp, user_id, ref_type, ref_id, note, occurred_at | دفتر الأستاذ والمحاسبة الآلية |
| `audit_logs` | admin_id, action, target_type, target_id, meta(json) | سجل أمان إجراءات الإدارة |

---

## 6) خطة التنفيذ التفصيلية

### المرحلة 0 — التأسيس والنشر على الهوست (الأسبوع 1)
- [ ] فحص بيئة الهوست المشترك وتأكيد توافق PHP 8.3 CLI مع الامتدادات الأساسية.
- [ ] إنشاء قاعدة البيانات والمستخدم بصلاحيات كاملة من cPanel.
- [ ] إعداد هيكل Laravel 12 محلياً في مجلد المشروع وربطه بالريبو `https://github.com/zokmzokm/ai.egdr`.
- [ ] إنشاء بنية الواجهات (Livewire 3 + Tailwind CSS 4 RTL + Alpine.js 3).
- [ ] تجهيز عقود البوابات الأساسية ومهاجرات الـ Database Schema المبدئية (`gateways`, `settings`, `ai_calls`).
- [ ] إعداد صفحة هبوط "Coming Soon" احترافية تتضمن عداداً ونموذج اشتراك أولي (Waitlist).
- [ ] بناء الأصول محلياً `npm run build`، رفع المشروع عبر Git، وتوجيه Document Root إلى مجلد `public`.
- [ ] تفعيل AutoSSL على `ai.egdr.net` واختبار مسار `/health` بنجاح.
- [ ] تفعيل الـ Cron الخاص بالـ Scheduler واختبار Job تجريبي يعمل في الخلفية بنجاح.

---

### المرحلة 1 — المُحسِّن اللحظي + بوابات الدفع (الأسابيع 2–4) 💰
- [ ] ربط `SerpProvider` مع DataForSEO وتخزين كاش 24 ساعة.
- [ ] خدمة تطبيع النصوص العربية (إزالة التشكيل، توحيد الألفات والياءات والهاءات) لتحليل الكلمات بدون المساس بالنص الأصلي.
- [ ] محرر المقال المتفاعل (TipTap + Livewire) مع حساب السكور اللحظي من 0 لـ 100 وتحديث قائمة الكلمات الناقصة.
- [ ] زر إعادة صياغة الفقرات بالذكاء الاصطناعي مع خصم الرصيد وتسجيل التكلفة بدقة.
- [ ] تكامل الدفع بـ Paymob (كروت بنكية + محافظ ذكية) مع التحقق الأمني بـ HMAC.
- [ ] مسار دفع InstaPay اليدوي: رفع الإيصال ومراجعته من لوحة الأدمن.
- [ ] التحقق الصارم من الكوتة المتبقية قبل أي إجراء مكلف.

---

### المرحلة 2 — الكاتب الذكي + النشر المباشر (الأسابيع 5–6)
- [ ] توليد Brief احترافي آلياً بناءً على نتائج أول 10 منافسين.
- [ ] توليد مقال متكامل بضغطة زر مع أسئلة وإجابات مباشرة تناسب محركات الذكاء الاصطناعي.
- [ ] توليد Schema JSON-LD (Article + FAQPage) وحقنها تلقائياً.
- [ ] ربط مدونات ومواقع WordPress عبر REST API وApplication Passwords المشفرة.
- [ ] النشر الفوري بضغطة زر وتخزين معرف المقال في ووردبريس `wp_post_id`.
- [ ] جدولة النشر بتواريخ مستقبلية عبر الـ Scheduler.

---

### المرحلة 3 — رصد وتصليح GEO «الدايرة المقفولة» (الأسابيع 7–9) 🏆
- [ ] تشغيل استعلامات الرصد اليومية على Perplexity وOpenAI وGemini.
- [ ] تحليل الإجابات بدقة للتفرقة بين مجرد ذكر البراند `brand_mentioned` وبين الاستشهاد بالرابط `url_cited`.
- [ ] كشف الفجوات وتوليد كتل محتوى إجابة مباشرة لحقنها في المقالات تلقائياً أو بموافقة المستخدم.
- [ ] إعادة اختبار الأسئلة بعد 48–72 ساعة من النشر وتوليد تقرير قبل/بعد الموثق برابط مشاركة عام.
- [ ] إطلاق أداة الفحص المجانية على الصفحة الرئيسية مع تأمينها بـ Cloudflare Turnstile.

---

### المرحلة 4 — الترتيب والإصلاح الذاتي (الأسابيع 10–11)
- [ ] رصد ترتيب الكلمات في جوجل يومياً عبر DataForSEO.
- [ ] رصد هبوط ترتيب المقالات القديمة (Content Decay) وتنبيه المستخدم أسبوعياً.
- [ ] اقتراح تعديلات وتحديثات سريعة لتنشيط المقالات المتراجعة ونشرها مباشرة.
- [ ] إصدار تقارير أسبوعية بصيغة PDF قابلة للطباعة والمشاركة للعملاء والوكالات.

---

## 7) الأمان والجودة (Definition of Done)
1. تشفير تام لكافة المفاتيح وكلمات المرور الخاصة بووردبريس والبوابات.
2. عزل مسار التطبيق خارج مجلد الويب لضمان استحالة قراءة `.env`.
3. اختبار استرجاع نسخة احتياطية من S3 بنجاح.
4. اختبارات Pest لكافة المسارات الحساسة (الدفع، الكوتة، الحساب المالي، النشر).
