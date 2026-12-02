# Eyes Platform — Development Roadmap (M0 → M14)

Execution strictly follows the mandatory dependency gates (§20):

1. **M0 — Full Project Audit (Current)**: Baseline code, security, feature matrix, and test inventory (`docs/audit/*.md`).
2. **M1 — Super Admin Unlimited Access**: Centralized `EntitlementService`, `QuotaService`, `CreditService`, Policies, and `Owner Testing Lab` (Owner Unlimited Mode vs isolated Customer Simulation Mode) + AI cost logging without commercial credit deduction.
3. **M2 — Critical Security Hardening**: Fix `FreeCitationScanner::quickCheckout()` account takeover, remove `resetAttempts()`, close `fawaterakCallback()` & production `mockCheckout()`, enforce Paymob/Fawaterak HMAC/server verification + atomic `DB::transaction`, strip `is_admin`/`ai_credits_balance` from `User::$fillable`, add `#[Locked]` + Policies on all Livewire actions, remove `Http::withoutVerifying()`, add SSRF guard, sanitize `/health`, add email verification & password reset.
4. **M3 — AI Engine 2.0**: Multi-provider gateway (OpenAI, Gemini, DeepSeek, Perplexity, Claude), model registry, smart routing, fallback, circuit breaker, atomic credit ledger (`CreditTransaction`).
5. **M4 — SEO Intelligence Suite**: Google Search Console OAuth, Keyword Intelligence, Competitor Gap Analysis, Technical SEO Crawler (with SSRF protection).
6. **M5 — Professional GEO & AI Visibility Engine**: Grounded search monitoring, citation analytics, GEO readiness scoring, Closed Loop 2.0 with human approval.
7. **M6 — Eyes Content Studio**: Rich editor, briefs, outlines, fact-checking/sources, intent-driven quality scoring, industry templates.
8. **M7 — WordPress & Publishing Center**: Two-way sync, categories/tags/featured images, Yoast/RankMath, publishing logs & retry.
9. **M8 — Eyes Autopilot**: Scheduled audits, opportunity engine, approval center, cost budget, emergency pause.
10. **M9 — Super Admin Dashboard**: MRR, API expenses, user management, audit trail, Owner Unlimited / Customer Simulation switchers.
11. **M10 — UI/UX & Design System**: Unified RTL SaaS navigation, light/dark tokens, onboarding flow.
12. **M11 — SaaS Business & Agency Features**: Coupons, trials, invoices, annual billing, team workspaces, white-label reports.
13. **M12 — Analytics & Reporting**: Exportable PDF/CSV/Excel reports with clear data provenance.
14. **M13 & M14 — Performance, Infrastructure, CI/CD & Final Regression**: Queue monitoring, MySQL integration tests, GitHub Actions CI, full SA-01..SA-12 & SEC-01..SEC-10 sign-off.
