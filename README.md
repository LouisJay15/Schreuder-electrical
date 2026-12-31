# Aloe Credit website

## Put it live on Xneelo
1. **Database.** In konsoleH create a MySQL database and user. Import `backend/db/schema.sql` with phpMyAdmin. If the panel allows it, give the site's user only SELECT, INSERT, UPDATE and DELETE.
2. **Settings.** Copy `.env.example` to `.env` in the folder **above** `public_html`, and fill it in. Make `APP_KEY` with `php backend/scripts/make_key.php`. Keep a copy of that key in a password manager: without it, staff authenticator apps stop working.
3. **Files.** Upload everything except `.git`, `docs` and `tests` to `public_html`. Include `.htaccess`.
4. **HTTPS.** Switch on the SSL certificate, then open the site and check that `http://` moves to `https://`.
5. **Email.** `MAIL_FROM` must be a real mailbox on your domain with SPF and DKIM set up. Register an account and check that the code arrives. Nobody can sign in if email does not work.
6. **First admin.** Register on the site, then run `php backend/scripts/make_admin.php you@yourdomain.co.za` over SSH. Open `/admin/` and set up the authenticator app. Save the recovery codes.
7. **Daily clean-up.** Add a cron job: `php /path/to/public_html/backend/scripts/prune.php`.
8. **Search engines.** Add the site to Google Search Console and submit `/sitemap.xml`.

Work through `docs/RELEASE_CHECKLIST.md` before you announce it.

## Where things are
| What | Where |
| --- | --- |
| Guide and FAQ answers | `assets/data/guide.json` |
| Articles | `insights/articles.php` and `insights/text/` |
| Page layout, logo, footer | `backend/includes/view.php` |
| Sign-in and security | `backend/includes/` |

A staff member lost their phone and codes: `php backend/scripts/make_admin.php their@email --reset-2fa`
