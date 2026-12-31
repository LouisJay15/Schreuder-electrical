# Aloe Credit website

Plain PHP 8 + MySQL for Xneelo shared hosting. No build step, no packages, no third-party scripts.

**Before changing anything that touches accounts, forms, the database or personal data, read `docs/VIBE_CODE_SECURITY_GUIDE.md`.** How each check is met is in `docs/RELEASE_CHECKLIST.md`.

## Rules
- This repository is public. Never commit secrets, client data, or internal figures (rates under discussion, funding, client numbers, partner terms).
- Do not state a licence, registration, partner name, rate, payout time or guarantee on the site unless the owner has confirmed it in writing. The licence line comes from `LICENCE_STATEMENT` in `.env`.
- Aloe Credit lends rand against crypto, mainly white-label through regulated platforms. It is not a consumer, unsecured or payday lender.
- The guide answers only from `assets/data/guide.json`. That file is public and also feeds `/questions`. There is no AI service behind it.
- All SQL goes through `q()` with placeholders. All output goes through `e()`. The CSP blocks inline scripts and inline styles, so use files.
- Admin access is decided by the database on every request (`require_admin()`), never by the browser.
- Copy: plain English, sentence case, no em dashes, no invented proof.

## Tests
- `node --test tests/guide.test.js` and `php tests/leak.php` need nothing else.
- `tests/site.test.js` needs a local test copy with Apache, MySQL and caught mail. Never point it at the live site.
