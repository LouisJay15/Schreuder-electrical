# Production Readiness & Security Guide for AI-Assisted ("Vibe") Coding

> **Target Audience:** Software Engineers, Tech Leads, and AI Coding Agents (Cursor, Copilot, Claude Code, Windsurf, Devin, etc.).  
> **Purpose:** AI-generated code optimizes for *working happy paths* and rapid prototyping. It frequently omits authorization boundaries, cryptographic verification, business-logic invariants, and operational safeguards. Every pull request and agent-generated feature **must** satisfy the relevant controls in this document before merging to production.

---

## How to Use This Guide with AI Agents
Copy this document into your repository (e.g., `/docs/VIBE_CODE_SECURITY_GUIDE.md`) and reference it in your agent system rules (`.cursorrules`, `CLAUDE.md`, `AGENTS.md`, or `.github/copilot-instructions.md`):

```text
Before finalizing any backend endpoint, database migration, payment flow, LLM integration,
or deployment config, read docs/VIBE_CODE_SECURITY_GUIDE.md and verify that your changes
do not violate any applicable rules. Explicitly list any trade-offs or deferred items.
```

---

## Quick Index (25 Core Checks)

| Domain | Checks Covered |
| :--- | :--- |
| **1. Access Control & Auth** | Broken Access Control, Row Level Security, Privilege Escalation, Two-Factor Login, Rate Limiting, Session Timeouts, Leftover Test Accounts |
| **2. Secrets & Dependencies** | Exposed API Keys, Secrets in Git History, Outdated Packages |
| **3. Input & Injection Defense** | Server-Side Validation, SQL Injection, Cross-Site Scripting (XSS), Prompt Injection, File Upload Checks |
| **4. Payments & Business Logic** | Price Tampering, Payment Webhooks, Discount Code Stacking, Hosted Checkout |
| **5. AI & Cost Controls** | AI Spend Limits |
| **6. Compliance & Infrastructure** | Data Residency, Privacy Policies, Audit Logs, Backup Restores, Dev vs Prod, Load Testing |

---

## 1. Access Control & Authentication

### 1.1 Broken Access Control (IDOR / BOLA)
* **The Vibe-Code Trap:** AI writes endpoints like `GET /api/invoices/:id` or `DELETE /api/projects/:id` that only check *if the user is logged in* (`if (!session)`), without checking *if the logged-in user owns the resource*.
* **Impact:** Any authenticated user can read, modify, or delete another user's or tenant's data by guessing or incrementing IDs.
* **Mandatory Controls:**
  * Always scope database queries by both the resource ID **and** the authenticated owner/tenant ID (e.g., `WHERE id = $1 AND organization_id = $2`).
  * Use non-guessable identifiers (UUIDv4/v7 or ULID) for public-facing URLs—*in addition to*, never as a replacement for, authorization checks.
  * Deny by default: every new route must explicitly declare its required role/permission middleware.
* **Agent Verification Rule:** *Never query or mutate a user-owned record by `id` alone. Always derive `userId` / `orgId` from the verified server session token, never from `req.body`, `req.query`, or `req.params`.*

### 1.2 Row Level Security (RLS)
* **The Vibe-Code Trap:** When using BaaS platforms (Supabase, Firebase, Postgres with PostgREST), AI often leaves tables with RLS disabled or creates permissive `USING (true)` policies just to make the frontend work quickly.
* **Impact:** Anyone with the public anon key can dump or wipe your entire database directly from the browser console.
* **Mandatory Controls:**
  * Enable RLS on **every** table in Postgres (`ALTER TABLE table_name ENABLE ROW LEVEL SECURITY;`).
  * Write explicit `SELECT`, `INSERT`, `UPDATE`, and `DELETE` policies tied to `auth.uid()` or verified tenant claims.
  * Use `WITH CHECK (...)` on `INSERT` and `UPDATE` policies so users cannot reassign rows to someone else's `user_id` or `org_id`.
  * Keep service-role keys strictly on the backend; never expose them to client bundles.

### 1.3 Privilege Escalation
* **The Vibe-Code Trap:** AI generates `UPDATE users SET ...` using raw request bodies (`db.user.update({ data: req.body })`), allowing a user to pass `{"role": "admin", "isVerified": true, "plan": "enterprise"}` in a profile update request.
* **Impact:** Standard users silently promote themselves to administrators or bypass paid tiers (Mass Assignment).
* **Mandatory Controls:**
  * Use strict allowlists (e.g., Zod `.pick()` / Pydantic DTOs) for every update endpoint—only accept the exact fields a user is permitted to edit.
  * Enforce role and permission checks exclusively server-side on every admin/staff endpoint; never rely on hidden UI buttons or client-side route guards.
  * Prevent horizontal/vertical tenant jumps: verify membership in the target workspace before executing any action.

### 1.4 Two-Factor Login (2FA / MFA)
* **The Vibe-Code Trap:** Apps launch with password-only login (or no MFA enforcement for privileged accounts) because MFA flows add friction to early demos.
* **Impact:** A single leaked or reused password compromises admin panels, billing settings, and customer data.
* **Mandatory Controls:**
  * Require MFA (TOTP authenticator app or Passkeys/WebAuthn) for **all** admin, internal, and billing-manager accounts.
  * Offer MFA to all end users and enforce re-authentication before sensitive actions (changing email, exporting data, deleting accounts, rotating API keys).
  * Store recovery codes hashed (just like passwords) and invalidate them upon single use.

### 1.5 Rate Limiting
* **The Vibe-Code Trap:** Endpoints like `/login`, `/forgot-password`, `/api/send-email`, and `/api/chat` have zero throttling.
* **Impact:** Credential stuffing, brute-force OTP guessing, email/SMS bombing, denial-of-service, and runaway cloud/AI bills.
* **Mandatory Controls:**
  * Apply tiered rate limits at the edge/API gateway (e.g., Redis-backed sliding window or Cloudflare WAF):
    * **Strict** on auth/OTP/password-reset routes (e.g., 5 attempts per 15 min per IP + account).
    * **Moderate** on mutation and expensive compute/AI routes.
    * **Global** per-IP and per-user limits on standard APIs.
  * Return standard `429 Too Many Requests` with a `Retry-After` header.
  * Add exponential backoff or temporary lockouts on repeated failed logins.

### 1.6 Session Timeouts & Token Lifecycle
* **The Vibe-Code Trap:** AI issues JWTs with `expiresIn: '365d'` (or no expiration), stores them in `localStorage`, and builds no server-side revocation on logout.
* **Impact:** Stolen tokens remain valid indefinitely; logging out only clears the browser state while the session stays active.
* **Mandatory Controls:**
  * Use short-lived access tokens (e.g., 15–60 minutes) paired with rotating refresh tokens.
  * Store session/refresh tokens in `HttpOnly`, `Secure`, `SameSite=Lax` (or `Strict`) cookies—not `localStorage`.
  * Implement both **idle timeout** (e.g., 24h for standard apps, 15–30m for sensitive/admin apps) and **absolute max session lifetime**.
  * Invalidate all active sessions/refresh tokens upon password change, MFA reset, or explicit "Log out of all devices."

### 1.7 Leftover Test Accounts
* **The Vibe-Code Trap:** Seed scripts create `admin@example.com` / `password123` or backdoor dev logins (`if (email === 'test@dev.com') return true`) that accidentally run in production.
* **Impact:** Trivial, unlogged administrative takeover of the production environment.
* **Mandatory Controls:**
  * Gate seed scripts behind explicit environment checks (`if (process.env.NODE_ENV === 'production') throw new Error(...)`).
  * Audit production databases before launch and remove all `@test`, `@example`, demo, and hardcoded accounts.
  * Never hardcode bypass flags, magic OTP codes (e.g., `000000`), or mock auth providers in production code paths.

---

## 2. Secrets & Dependencies

### 2.1 Exposed API Keys
* **The Vibe-Code Trap:** AI puts `OPENAI_API_KEY`, `STRIPE_SECRET_KEY`, or database URLs directly in frontend code (`NEXT_PUBLIC_`, `VITE_`, `REACT_APP_`), mobile binaries, or committed `.env` files.
* **Impact:** Automated scrapers steal keys within seconds of deployment, leading to massive unauthorized charges or full data breaches.
* **Mandatory Controls:**
  * Keep all private keys strictly on server-side runtimes; proxy third-party API calls through your backend.
  * Audit frontend environment prefixes: only truly public identifiers (e.g., Stripe publishable key, analytics project ID) may use `NEXT_PUBLIC_` / `VITE_`.
  * Apply least-privilege scoping and IP/domain restrictions to every API key at the provider dashboard.

### 2.2 Secrets in Git History
* **The Vibe-Code Trap:** A developer commits a `.env` file or hardcoded token, realizes it, deletes the line in the next commit, and pushes. The secret still lives forever in the Git commit graph.
* **Impact:** Anyone with repo access (or public GitHub scrapers) can retrieve the old commit and extract live credentials.
* **Mandatory Controls:**
  * **Assume compromised immediately:** Rotate/revoke any secret the moment it hits Git—deleting the commit is *not* enough.
  * Add `.env*` (keeping only `.env.example` with dummy placeholders) to `.gitignore` on day one.
  * Enforce pre-commit secret scanning (`gitleaks`, `trufflehog`) locally and in CI/CD pipelines.
  * If history must be scrubbed after rotation, use `git filter-repo` and force-push all branches/tags.

### 2.3 Outdated & Vulnerable Packages (Supply Chain)
* **The Vibe-Code Trap:** AI models frequently hallucinate package names (slopsquatting) or install outdated library versions from their training cutoff that contain known CVEs.
* **Impact:** Remote code execution, prototype pollution, or malicious typosquatted packages running in your build/runtime.
* **Mandatory Controls:**
  * Manually verify any new package proposed by an AI agent (check download counts, maintenance activity, repository link, and exact spelling).
  * Commit lockfiles (`package-lock.json`, `pnpm-lock.yaml`, `uv.lock`, `poetry.lock`) and use frozen installs (`npm ci`, `pnpm install --frozen-lockfile`) in CI.
  * Enable automated dependency scanning and updates (Dependabot, Renovate, `npm audit`, Snyk/Trivy) and block deploys on Critical/High CVEs.

---

## 3. Input & Injection Defense

### 3.1 Server-Side Validation
* **The Vibe-Code Trap:** AI writes great Zod/React Hook Form validation on the *client* for UX, then trusts `req.body` directly on the *server*.
* **Impact:** Attackers bypass the browser using `curl`/Postman and submit negative numbers, invalid types, oversized strings, or malformed JSON.
* **Mandatory Controls:**
  * Treat **all** client input (body, query params, headers, cookies, webhooks) as untrusted.
  * Validate schema, data types, string lengths, numeric ranges, and enums server-side on every endpoint.
  * Reject unknown/unexpected fields (strict schema parsing).

### 3.2 SQL Injection
* **The Vibe-Code Trap:** AI builds dynamic search/filter queries using string interpolation (``SELECT * FROM users WHERE name LIKE '%${query}%'``) or raw ORM escape hatches (`$queryRawUnsafe`, `sequelize.literal`).
* **Impact:** Full database extraction, modification, or deletion by injecting SQL payloads into input fields.
* **Mandatory Controls:**
  * Always use parameterized queries / prepared statements or safe ORM query builders.
  * Never interpolate user input into table names, column names, or `ORDER BY` clauses—map those against an explicit hardcoded allowlist.
  * Ban `$queryRawUnsafe` / string-concatenated SQL in code reviews and lint rules.

### 3.3 Cross-Site Scripting (XSS)
* **The Vibe-Code Trap:** To render rich text, markdown, or AI responses quickly, AI uses `dangerouslySetInnerHTML`, `v-html`, `innerHTML`, or disables auto-escaping.
* **Impact:** Attackers inject malicious `<script>` tags or event handlers that steal session tokens, hijack accounts, or perform actions as the victim.
* **Mandatory Controls:**
  * Rely on framework default auto-escaping; avoid raw HTML injection sinks.
  * If rendering user-provided HTML or Markdown is required, sanitize the output strictly using an allowlist sanitizer (e.g., `DOMPurify`) before rendering.
  * Deploy a strict **Content Security Policy (CSP)** header restricting script sources, and validate user-supplied URLs to block `javascript:` and `data:` protocols.

### 3.4 Prompt Injection (AI/LLM Features)
* **The Vibe-Code Trap:** Apps concatenate untrusted user text, scraped webpages, emails, or uploaded PDFs directly into a system prompt and give the LLM tool-calling access (e.g., sending emails, querying databases, issuing refunds).
* **Impact:** Attackers override instructions to exfiltrate system prompts, leak other users' data, or trigger unauthorized tool executions.
* **Mandatory Controls:**
  * **Never** treat the LLM as a security boundary or authorization layer.
  * Enforce all permissions, row-level scoping, and data access in deterministic backend code *before* and *after* tool calls.
  * Clearly separate trusted system instructions from untrusted user/document content.
  * Require explicit **human-in-the-loop confirmation** for destructive or high-impact tool actions (deletes, transfers, external emails).
  * Validate and sanitize LLM outputs before passing them to SQL, shell commands, HTML renderers, or downstream APIs.

### 3.5 File Upload Checks
* **The Vibe-Code Trap:** AI creates upload endpoints that accept any file, trust the client's `Content-Type` header or file extension, save files using the original filename (`uploads/${file.name}`), and serve them from the main app domain.
* **Impact:** Path traversal (`../../etc/passwd`), stored XSS via uploaded `.svg`/`.html` files, malicious executables, or storage-exhaustion DoS.
* **Mandatory Controls:**
  * Enforce strict file size limits and allowlist specific safe extensions.
  * Inspect actual **magic bytes / MIME signatures** server-side—do not trust `file.type` alone.
  * Rename uploaded files to random UUIDs; never use the user-supplied filename in filesystem paths.
  * Store uploads in isolated object storage (S3/R2/GCS) served from a separate domain/CDN with `Content-Disposition: attachment` for untrusted types.

---

## 4. Payments & Business Logic

### 4.1 Price Tampering
* **The Vibe-Code Trap:** The frontend calculates the cart total, applies taxes/discounts, and sends `{ items, totalAmount: 19.99 }` to the backend, which passes `totalAmount` straight to Stripe/Paystack.
* **Impact:** Attackers intercept the request and change `totalAmount` to `0.01` (or negative numbers) to buy products for free.
* **Mandatory Controls:**
  * **Never** accept prices, totals, tax amounts, or subscription tiers from the client.
  * Accept only `productId` / `priceId` and validated positive integer `quantity`.
  * Look up authoritative prices from your database or payment provider server-side and compute totals on the backend.

### 4.2 Payment Webhooks
* **The Vibe-Code Trap:** AI fulfills orders or upgrades subscriptions inside the frontend `success_url` redirect callback, or exposes a `/webhook` route that accepts any JSON payload without verifying the cryptographic signature.
* **Impact:** Users trigger upgrades simply by visiting `/checkout/success` or sending a fake `POST /webhook` saying `"status": "paid"`.
* **Mandatory Controls:**
  * Fulfill orders, credits, and subscription entitlements **exclusively** via verified backend webhooks (never frontend redirects).
  * Verify the payment provider's cryptographic webhook signature (e.g., `stripe.webhooks.constructEvent`) using the **raw** request body.
  * Implement **idempotency**: store processed `event_id` values in the database with a `UNIQUE` constraint so retried webhooks never double-credit a user.

### 4.3 Discount Code Stacking & Abuse
* **The Vibe-Code Trap:** Promo logic lacks atomicity, expiration checks, per-user limits, or mutual exclusion rules.
* **Impact:** Users stack multiple coupons to get 100%+ off, reuse single-use codes via race conditions (sending 10 concurrent requests), or guess sequential codes (`SAVE10`, `SAVE20`).
* **Mandatory Controls:**
  * Enforce promo rules server-side inside a **database transaction** with row-level locking (`SELECT ... FOR UPDATE`) or atomic conditional updates to prevent race conditions.
  * Explicitly define stacking rules (default: **one promo code per order**).
  * Validate expiration dates, minimum cart value, eligible SKUs, global usage caps, and per-user redemption limits on every checkout confirmation.

### 4.4 Hosted Checkout
* **The Vibe-Code Trap:** Developers build custom credit card input forms directly on their server to "match the brand UI," pulling the entire app into heavy PCI-DSS compliance scope.
* **Impact:** Extreme liability if card numbers leak through logs, XSS, or compromised dependencies.
* **Mandatory Controls:**
  * Use **hosted checkout pages** (e.g., Stripe Checkout, Paystack Hosted Page, Paddle, Lemon Squeezy) or tokenized embedded elements (Stripe Elements) so raw PAN/CVV data never touches your servers.
  * Ensure your backend never logs raw payment payloads, card numbers, or banking credentials.

---

## 5. AI & Cost Controls

### 5.1 AI Spend Limits
* **The Vibe-Code Trap:** AI features call premium models (`gpt-4o`, `claude-opus`, image/video APIs) with uncapped `max_tokens`, no per-user quotas, and recursive agent loops without exit conditions.
* **Impact:** A single runaway loop, scraper bot, or malicious user can rack up thousands of dollars in API bills overnight.
* **Mandatory Controls:**
  * Set **hard monthly spending caps** and budget alerts directly inside your AI provider billing dashboards (OpenAI, Anthropic, Google Cloud, etc.).
  * Enforce per-user and per-tenant token/request quotas tracked in your database or Redis.
  * Always cap `max_tokens`, input prompt lengths, conversation history windows, and maximum agent tool-call iterations.
  * Add circuit breakers and timeouts on all outbound LLM API calls.

---

## 6. Compliance, Privacy & Infrastructure

### 6.1 Data Residency
* **The Vibe-Code Trap:** Spinning up the default US database region, US S3 bucket, and global CDN without checking customer contracts or local privacy laws (e.g., POPIA, GDPR, HIPAA).
* **Impact:** Legal non-compliance, failed enterprise security reviews, and inability to onboard regulated customers.
* **Mandatory Controls:**
  * Confirm required geographic regions for primary databases, backups, object storage, and third-party AI/analytics processors *before* provisioning production infrastructure.
  * Document every sub-processor and where data is stored/processed.
  * Disable data-retention/model-training flags on third-party LLM APIs where customer data is sent.

### 6.2 Privacy Policies & Data Minimization
* **The Vibe-Code Trap:** Launching with no privacy policy, generic unedited templates, or silently collecting excessive PII and sending it to analytics/session-replay tools.
* **Impact:** Regulatory fines (GDPR/POPIA/CCPA), app store rejections, and loss of user trust.
* **Mandatory Controls:**
  * Publish accurate, accessible **Privacy Policy** and **Terms of Service** pages that reflect your *actual* data collection, cookies, AI processing, and third-party sub-processors.
  * Practice data minimization: don't collect or store fields you don't need.
  * Build functioning data-deletion ("right to be forgotten") and data-export workflows, and mask PII in session-replay/analytics tools.

### 6.3 Audit Logs
* **The Vibe-Code Trap:** Apps rely only on ephemeral `console.log` statements, leaving zero record of who deleted data, changed permissions, issued refunds, or exported customer lists.
* **Impact:** When an incident or dispute happens, you cannot determine what happened, when, or who was responsible.
* **Mandatory Controls:**
  * Write structured, append-only audit logs for all security-sensitive and high-impact events: login/logout, MFA changes, role/permission updates, billing/refund actions, API key creation/revocation, data exports, and destructive mutations.
  * Include: `timestamp (UTC)`, `actor_id`, `action`, `target_resource`, `ip_address`, `user_agent`, and `outcome` (success/failure).
  * **Never** log secrets, passwords, access tokens, or full sensitive PII inside audit or application logs.

### 6.4 Backup Restores
* **The Vibe-Code Trap:** Assuming "automated daily backups are enabled" on the cloud dashboard means recovery works—without ever testing a restore.
* **Impact:** Discovering during an outage or ransomware incident that backups are corrupted, missing tables, or take 18 hours to restore.
* **Mandatory Controls:**
  * Enable automated daily backups and Point-in-Time Recovery (PITR) for production databases, plus versioning/replication for critical object storage.
  * Define your **RPO** (max acceptable data loss) and **RTO** (max acceptable downtime).
  * Perform and document a **full restore drill** to an isolated staging environment on a recurring schedule (e.g., quarterly) and verify data integrity.

### 6.5 Dev vs Prod Isolation
* **The Vibe-Code Trap:** Sharing the same database, Stripe live keys, S3 bucket, or Firebase project across local laptops, staging, and production.
* **Impact:** An AI agent running a migration reset (`prisma migrate reset`) or test script wipes real customer data or emails real users from a dev machine.
* **Mandatory Controls:**
  * Maintain strict separation between `local`, `staging`, and `production`: separate databases, separate cloud projects/accounts, separate API keys, and separate webhook endpoints.
  * Never copy raw production PII down to developer laptops; use anonymized or synthetic seed data for dev/staging.
  * Require explicit manual approval and CI checks before applying destructive schema migrations to production.

### 6.6 Load Testing
* **The Vibe-Code Trap:** Apps are only tested by 1 developer clicking around locally with 10 rows in the database.
* **Impact:** On launch day, N+1 queries, missing database indexes, unpooled serverless connections, or memory leaks crash the app immediately.
* **Mandatory Controls:**
  * Add database indexes on all foreign keys and frequently filtered/sorted columns; check query plans (`EXPLAIN ANALYZE`) for slow queries.
  * Use connection pooling (e.g., PgBouncer / Supabase Supavisor) for serverless/high-concurrency runtimes.
  * Run basic load/stress tests (e.g., `k6`, Artillery, Locust) against staging simulating expected peak traffic (plus a 2–3x safety margin) before major launches.
  * Monitor p95/p99 latency, error rates, DB CPU/connections, and configure uptime alerting.

---

## Pre-Production Release Checklist

Copy this checklist into your Pull Request or Release template:

- [ ] **Auth & Access:** Every endpoint checks *ownership/tenant*, not just authentication.
- [ ] **Database:** RLS is enabled on all tables with explicit least-privilege policies.
- [ ] **Inputs:** Strict server-side schema validation + parameterized queries everywhere.
- [ ] **Secrets:** Zero private keys in frontend bundles or Git history; pre-commit scanning active.
- [ ] **Rate Limits:** Auth, OTP, password reset, email, and AI endpoints are rate-limited.
- [ ] **Sessions:** Short-lived tokens, `HttpOnly`/`Secure` cookies, server-side revocation on logout.
- [ ] **Cleanliness:** Zero leftover test/demo accounts or dev bypass flags in production.
- [ ] **Files:** Uploads verified by magic bytes, size-capped, renamed to UUIDs, stored on isolated CDN/bucket.
- [ ] **Payments:** Prices computed server-side; fulfillment strictly via signed, idempotent webhooks; hosted checkout used.
- [ ] **AI Safety:** Hard provider spend caps, per-user quotas, `max_tokens` limits, and deterministic permission checks outside the LLM.
- [ ] **Operations:** Audit logs active, backups restore-tested, Dev/Staging/Prod strictly isolated, basic load test passed.
- [ ] **Compliance:** Data residency verified, Privacy Policy/ToS live and accurate, dependencies audited.