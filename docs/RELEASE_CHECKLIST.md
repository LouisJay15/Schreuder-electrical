# Release checklist

Based on `VIBE_CODE_SECURITY_GUIDE.md`. "Built" means it is in the code. "You" means it can only be done on the live hosting account.

| Check | State |
| --- | --- |
| 1.1 Ownership checks | Built and tested. Queries are scoped to the signed-in user |
| 1.2 Row-level security | MySQL has none. Give the database user the four basic rights only. **You** |
| 1.3 Privilege escalation | Built and tested. Role is never read from a form |
| 1.4 Two-factor sign-in | Built and tested. Email code for clients, authenticator app and recovery codes for admins |
| 1.5 Rate limits | Built and tested, including parallel requests and forged address headers |
| 1.6 Sessions | Built and tested. 30 minutes idle (15 for admins), 8 hours at most, all ended by a password change |
| 1.7 Test accounts | None in the code. Check the live user list. **You** |
| 2.1, 2.2 Secrets | `.env` is ignored by git, Gitleaks runs on every push. Turn on GitHub secret scanning. **You** |
| 2.3 Packages | None. Keep PHP on a supported version in konsoleH. **You** |
| 3.1 to 3.3 Input, SQL, scripts | Built and tested. Strict content security policy |
| 3.4 Prompt injection | Not applicable. The guide has no language model |
| 3.5 Uploads, 4.x Payments | Not applicable. The site has neither |
| 5.1 AI spend | Not applicable. Running cost is zero |
| 6.1 Data location | Confirm with Xneelo that the server and its backups are in South Africa. **You** |
| 6.2 Privacy | Policy, download and delete are built. Have an attorney review the wording. **You** |
| 6.3 Audit log | Built and tested. Kept 24 months |
| 6.4 Backups | Restore one into a separate database before launch, then every three months. **You** |
| 6.5 Separate environments | Use another database, `.env` and `APP_KEY` for testing. **You** |
| 6.6 Load | Run a load test on a staging copy, never on the live site. **You** |

## Facts to confirm before launch
- [ ] Licence and registration wording, if any (`LICENCE_STATEMENT`)
- [ ] The 60%, 70% and 80% levels in the worked example
- [ ] Terms of 3, 6 and 12 months
- [ ] Who runs identity checks in a white-label loan
- [ ] Whether private holders may enquire directly
- [ ] Contact email, Information Officer and company registration number
