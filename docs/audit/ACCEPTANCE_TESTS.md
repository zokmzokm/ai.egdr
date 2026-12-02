# Eyes Platform — Acceptance Tests Baseline (M0)

## 1. Current Automated Test Suite (Observed 2026-12-02)
- Command: `php artisan test`
- Result: **45 passed, 0 failed, 188 assertions** (`138.15s`, SQLite in-memory).
- Files: `AiServiceTest`, `ArticleEditorAndPublishTest`, `ArticleEditorRouteTest`, `AuthAndAdminTest`, `ExampleTest`, `FawaterakPaymentTest`, `GatewayTest`, `GeoClosedLoopTest`, `HealthTest`, `PowerFeaturesTest`, `ProjectsAndSerpTest`, `RankTrackerTest`, `RouteAuditTest`, `ArabicTextServiceTest`, `Unit/ExampleTest`.

---

## 2. Mandatory Super Admin Acceptance Criteria (`SA-01` .. `SA-12`)
| ID | Requirement | M0 Status |
|---|---|---|
| SA-01 | Super Admin accesses all tools without active subscription | `PARTIAL` (no central `EntitlementService`) |
| SA-02 | Super Admin generates articles with zero commercial credits | `PASS` (`User::hasAiCredits`) |
| SA-03 | Super Admin runs all GEO scans without paywalls | `PARTIAL` |
| SA-04 | Super Admin accesses all premium reports | `MISSING` |
| SA-05 | Super Admin creates projects without commercial limits | `PARTIAL` |
| SA-06 | Super Admin previews every subscription plan | `MISSING` (Owner Testing Lab missing) |
| SA-07 | Super Admin tests sandbox payment flows without real charges | `PARTIAL` |
| SA-08 | Customer Simulation applies customer restrictions in isolation | `MISSING` (currently switches to `client@ai.egdr.net`) |
| SA-09 | Regular users cannot access Owner Unlimited Mode | `PASS` (`AdminMiddleware`) |
| SA-10 | All real AI provider expenses remain recorded | `PARTIAL` |
| SA-11 | Customer data isolation remains enforced | `FAIL` (IDOR in `GeoDashboard` & `ProjectsManager`) |
| SA-12 | Future premium features respect centralized Super Admin entitlements | `MISSING` |

---

## 3. Mandatory Security Acceptance Criteria (`SEC-01` .. `SEC-10`)
| ID | Requirement | M0 Status |
|---|---|---|
| SEC-01 | Existing account cannot be accessed via quick checkout without auth | `FAIL` (`FreeCitationScanner::quickCheckout`) |
| SEC-02 | Payment redirect cannot independently activate subscription | `FAIL` (`PaymentWebhookController::fawaterakCallback`) |
| SEC-03 | Unverified webhook cannot activate payment | `FAIL` (`PaymobService::verifyWebhook` defaults `$verified = true`) |
| SEC-04 | Duplicate payment notification cannot duplicate credits | `FAIL` (no `DB::transaction` / `lockForUpdate`) |
| SEC-05 | Cross-user project access is denied | `FAIL` (`ProjectsManager::analyzeKeyword`) |
| SEC-06 | Cross-user GEO publication is denied | `FAIL` (`GeoDashboard::publishFixNow`) |
| SEC-07 | Mock payment endpoints unavailable in Production | `FAIL` (`/billing/mock-fawaterak` active in all envs) |
| SEC-08 | Untrusted external URLs cannot access internal network resources | `FAIL` (no SSRF guard) |
| SEC-09 | Invalid TLS certificates are rejected | `FAIL` (`GeminiAiProvider` uses `withoutVerifying()`) |
| SEC-10 | Failed SEO/GEO provider requests cannot produce fake successful reports | `FAIL` (`SerpService` falls back to synthetic data silently) |
