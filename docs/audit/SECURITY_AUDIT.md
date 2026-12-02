# Eyes Platform — Security Audit (M0)

**Date:** 2026-12-02  
**Overall Security Gate Status:** **FAIL (Critical risks must be resolved in M1/M2 before new commercial features)**

---

## Critical Findings (`SECURITY_RISK`)

### 1. Account Takeover via Unauthenticated Quick Checkout
- **Severity:** CRITICAL (`SECURITY_RISK`)
- **Evidence:** `app/Livewire/Public/FreeCitationScanner.php:198-207`
- **Detail:** `quickCheckout()` runs `User::firstOrCreate(['email' => $this->customerEmail], ...)` and immediately calls `auth()->login($user)` with no password, OTP, or email verification. An attacker can enter any existing customer or Super Admin email and gain authenticated session access.

### 2. Unverified Payment Activation via Redirect Callback
- **Severity:** CRITICAL (`SECURITY_RISK`)
- **Evidence:** `app/Http/Controllers/Billing/PaymentWebhookController.php:84-103`
- **Detail:** `fawaterakCallback()` trusts query parameters (`status=success&invoice_id=...`) and calls `PaymobService::fulfillSubscription($payment)` without server-side signature or Fawaterak API verification.

### 3. Mock Payment Route Exposed in Production
- **Severity:** CRITICAL (`SECURITY_RISK`)
- **Evidence:** `routes/web.php:77`, `app/Http/Controllers/Billing/PaymentWebhookController.php:109-127`, `app/Services/Payment/FawaterakService.php:77-83`, `app/Services/Payment/PaymobService.php:48-49`
- **Detail:** `/billing/mock-fawaterak` is registered unconditionally in `routes/web.php` and fulfills payments on `POST`.

### 4. Paymob Webhook Defaults to Verified & Non-Atomic Fulfillment
- **Severity:** HIGH (`SECURITY_RISK`)
- **Evidence:** `app/Services/Payment/PaymobService.php:128-153, 166-192`
- **Detail:** `verifyWebhook()` initializes `$verified = true;` and skips HMAC verification if `$this->hmacSecret` or `$signature` is empty. `fulfillSubscription()` lacks `DB::transaction()` and `lockForUpdate()`, risking duplicate credit top-ups on concurrent webhooks.

### 5. Mass Assignment of Privilege & Balance Fields
- **Severity:** HIGH (`SECURITY_RISK`)
- **Evidence:** `app/Models/User.php:14`
- **Detail:** `#[Fillable(['name', 'email', 'password', 'phone', 'is_admin', 'ai_credits_balance', ...])]` exposes `is_admin` and `ai_credits_balance` to mass assignment.

### 6. Cross-Tenant IDOR & Unlocked Livewire Properties
- **Severity:** HIGH (`SECURITY_RISK`)
- **Evidence:**
  - `app/Livewire/Geo/GeoDashboard.php:14, 71, 83` (`$projectId` lacks `#[Locked]`; `publishFixNow()` and `retestFixNow()` load `GeoFix::where('id', $fixId)->firstOrFail()` without `user_id` check).
  - `app/Livewire/Projects/ProjectsManager.php:116` (`analyzeKeyword()` loads `Keyword::with('project')->findOrFail($keywordId)` without verifying `$keyword->project->user_id === auth()->id()`; `$selectedProjectId` lacks `#[Locked]`).
  - `app/Livewire/Articles/ArticleEditor.php:20-24` (`$articleId`, `$projectId`, `$keywordId` lack `#[Locked]`, though `saveArticle()`/`publishToWordPress()` filter by `user_id`).
  - No Laravel Policies exist (`app/Policies/` does not exist).

### 7. TLS Certificate Verification Disabled
- **Severity:** HIGH (`SECURITY_RISK`)
- **Evidence:** `app/Services/Ai/GeminiAiProvider.php:71, 139, 163`
- **Detail:** Outbound Gemini API calls use `Http::withoutVerifying()`, disabling TLS certificate validation.

### 8. Missing Rate-Limit Enforcement & SSRF Controls
- **Severity:** MEDIUM (`SECURITY_RISK`)
- **Evidence:** `app/Livewire/Public/FreeCitationScanner.php:167-174` (public `resetAttempts()` method allows any visitor to clear their own IP rate limit), `app/Livewire/Public/PublicAnalyticsDashboard.php` (HTTP fetch of user-supplied domain lacks private-IP/SSRF blocklist), `routes/web.php:35-65` (`/health` exposes Laravel/PHP versions and raw DB error message on failure).
