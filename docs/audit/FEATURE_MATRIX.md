# Eyes Platform — Feature Matrix (M0)

| Module / Feature | Status | Code Evidence | Notes |
|---|---|---|---|
| Public Landing & AI Citation Scanner | `SECURITY_RISK` / `PARTIAL` | `app/Livewire/Public/FreeCitationScanner.php` | Scanner works; `quickCheckout()` has account takeover; `resetAttempts()` bypasses rate limit |
| Public Pre-Subscription Analytics | `PARTIAL` | `app/Livewire/Public/PublicAnalyticsDashboard.php` | Live HTTP/robots/llms check works; needs SSRF protection & clear separation of preview vs live metrics |
| Authentication & Registration | `PARTIAL` | `app/Http/Controllers/Auth/AuthController.php` | Login/Register work; missing email verification, password reset, login rate limiting, MFA |
| Super Admin Entitlements & Owner Lab | `PARTIAL` / `MISSING` | `app/Models/User.php:48-68`, `routes/web.php:135-163` | Only `hasAiCredits()`/`deductAiCredits()` check `is_admin`; uses real user impersonation (`client@ai.egdr.net`); no `EntitlementService` or Owner Testing Lab |
| Projects & Keywords Management | `PARTIAL` / `SECURITY_RISK` | `app/Livewire/Projects/ProjectsManager.php` | CRUD works; `analyzeKeyword()` lacks ownership check; `$selectedProjectId` unlocked |
| Rank Tracker (`/projects/{id}/ranks`) | `COMPLETE` (local) / `PARTIAL` (live key) | `app/Livewire/Projects/RankTrackerDashboard.php`, `app/Services/Seo/RankTrackerService.php` | Snapshot history, delta, AI overview flag, `Serper.dev` & `DataForSEO` supported; needs live SERP key in prod |
| AI Engine & Credit Ledger | `PARTIAL` / `SECURITY_RISK` | `app/Services/Ai/AiService.php`, `GeminiAiProvider.php`, `OpenAiProvider.php` | Gemini & OpenAI exist; `withoutVerifying()` in Gemini; missing Perplexity/Claude, circuit breaker, atomic credit ledger |
| GEO Monitor & Closed Loop | `PARTIAL` / `SECURITY_RISK` | `app/Services/Geo/GeoMonitorService.php`, `GeoClosedLoopService.php`, `app/Livewire/Geo/GeoDashboard.php` | Monitor & fix loop exist; `GeoDashboard` has IDOR on `publishFixNow`/`retestFixNow`; needs human approval gates |
| Content Studio (`ArticleEditor`) | `PARTIAL` | `app/Livewire/Articles/ArticleEditor.php`, `ArticlesManager.php` | Basic generation, score, version table exist; missing rich brief/outline, fact-check, export, intent scoring |
| WordPress Publishing | `PARTIAL` | `app/Services/WordPress/WordPressPublisherService.php` | Basic REST publish + Schema injection; missing two-way sync, categories/tags/images, Yoast/RankMath |
| Payments & Subscriptions | `SECURITY_RISK` / `PARTIAL` | `PaymentWebhookController.php`, `FawaterakService.php`, `PaymobService.php`, `InstaPayService.php` | Critical callback/mock/HMAC gaps; non-atomic fulfillment |
| Google Search Console & Technical SEO | `MISSING` | — | No GSC OAuth, no full-site technical crawler |
| Eyes Autopilot & Agency Workspace | `MISSING` | — | Not implemented yet |
| Admin Dashboard (KPIs, Users, Costs) | `PARTIAL` | `app/Livewire/Admin/GatewaysManager.php` | Gateway & settings management only; no MRR/user/cost/audit dashboard |
| CI/CD Pipeline | `MISSING` | — | No `.github/workflows/` |
