# Eyes Platform — Current State Audit (M0)

**Date:** 2026-12-02  
**Branch:** `feature/m0-full-audit`  
**Production URL:** `https://ai.egdr.net`

---

## 1. Tech Stack & Runtime Versions (Verified)
| Component | Version / Source | Notes |
|---|---|---|
| PHP | `8.3.37` (local CLI) / `ea-php84` (production cPanel) | `composer.json` requires `^8.3` |
| Laravel Framework | `^13.17` (`composer.json`) | Full-stack Laravel + Livewire |
| Livewire | `^4.4` (`composer.json`) | Note: `README.md` still states Laravel 12 / Livewire 3 |
| Tailwind CSS / Vite | `@tailwindcss/vite ^4.0.0`, `tailwindcss ^4.0.0`, `vite ^8.0.0` (`package.json`) | Built to `public/build/` |
| Testing & Style | `phpunit/phpunit ^12.5.12`, `laravel/pint ^1.27` | No `larastan` installed |

---

## 2. Architecture & Domain Inventory
- **Routes (`routes/web.php`, `routes/console.php`)**: 23 registered application routes (`/` public landing, `/pricing`, `/analytics`, `/health`, `/login`, `/register`, `/logout`, `/dashboard`, `/projects/create`, `/articles`, `/projects/{project}/articles/create`, `/articles/{article}/edit`, `/projects/{project}/geo`, `/projects/{project}/ranks`, `/projects/{project}/llms.txt`, `/admin/gateways`, `/admin/switch-to-client`, `/admin/switch-back`, payment webhooks & `/billing/mock-fawaterak`).
- **Database Schema (`database/migrations/`)**: 19 migrations covering `users`, `cache`, `jobs`, `gateways`, `settings`, `ai_calls`, `projects`, `keywords`, `serp_snapshots`, `serp_results`, `articles`, `article_versions`, `prompts`, `prompt_runs`, `geo_fixes`, `plans`, `subscriptions`, `payments`, `rank_snapshots`.
- **Services (`app/Services/`)**:
  - AI: `AiService`, `GeminiAiProvider`, `OpenAiProvider` (`app/Contracts/AiProvider.php`).
  - SEO/SERP: `SerpService` (`Serper.dev` + `DataForSEO` + synthetic fallback), `RankTrackerService`, `ArabicTextService`, `SchemaBuilderService`, `LlmsTxtGeneratorService`.
  - GEO: `GeoMonitorService`, `GeoClosedLoopService`.
  - Publishing: `WordPressPublisherService`.
  - Payment: `FawaterakService`, `PaymobService`, `InstaPayService`.
- **Livewire Components (`app/Livewire/`)**: `FreeCitationScanner`, `PublicAnalyticsDashboard`, `PricingPlans`, `ProjectsManager`, `RankTrackerDashboard`, `ArticlesManager`, `ArticleEditor`, `GeoDashboard`, `GatewaysManager`.

---

## 3. Production & Infrastructure Reality
- **Production Hosting**: cPanel/WHM (`/home/egdr/ai.egdr.net`), MySQL/MariaDB database, `ea-php84` CLI available.
- **Configured Gateways in Production DB (verified read-only)**: `ai` (active) and 2 `payment` gateways (active). **`serp` gateway is NOT configured**, causing `SerpService` to fall back to `generateSyntheticSerp()`.
- **Queues & Scheduling (`routes/console.php`)**: `queue:work --stop-when-empty --max-time=50` scheduled every minute via `withoutOverlapping()->runInBackground()`.
- **CI/CD**: No `.github/workflows/` CI pipeline exists yet (`MISSING`).

---

## 4. Baseline Quality Checks (Executed 2026-12-02)
- `php artisan test`: **45 passed, 0 failed** (188 assertions, SQLite in-memory).
- `php vendor/bin/pint --test`: **FAIL** on 8 pre-existing files (`TestAiSearchCommand.php`, `AuthController.php`, `ProjectsManager.php`, `FreeCitationScanner.php`, `PublicAnalyticsDashboard.php`, `GeminiAiProvider.php`, `DatabaseSeeder.php`, `routes/web.php`).
