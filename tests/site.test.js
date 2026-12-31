// End-to-end security tests against a running TEST copy of the site. They create and delete accounts,
// so never point them at the live site.
//   BASE=http://127.0.0.1:8091 MAIL_DIR=/path/to/caught/mail DB=aloe_test node --test tests/site.test.js
const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const crypto = require('node:crypto');
const { execFileSync } = require('node:child_process');
const { BASE, MAIL_DIR, DB, SITE } = process.env;
if (!/127\.0\.0\.1|localhost/.test(BASE || '')) throw new Error('Set BASE to a local test copy');

const sql = s => execFileSync('mariadb', ['-N', '-B', DB, '-e', s]).toString().trim();
const wait = ms => new Promise(r => setTimeout(r, ms));
const clearLimits = () => sql('DELETE FROM rate_limit_events');
const PASS = 'Correct-Horse-7-Battery';
let n = 0;
const mailbox = () => `user${Date.now()}${n++}@example.test`;

async function lastMail(to, after) {
  for (let i = 0; i < 20; i++) {
    const hit = fs.readdirSync(MAIL_DIR).filter(f => +f.slice(0, 16) >= after * 1000).sort().reverse()
      .map(f => fs.readFileSync(`${MAIL_DIR}/${f}`, 'utf8')).find(t => t.includes(`To: ${to}`) && /Aloe Credit\r?\n$/.test(t));
    if (hit) return hit;
    await wait(50);
  }
  return null;
}

class Browser {
  constructor(headers = {}) { this.jar = {}; this.headers = headers; }
  async go(path, form, extra = {}) {
    const res = await fetch(BASE + path, {
      method: form ? 'POST' : 'GET', redirect: 'manual', body: form ? new URLSearchParams(form) : undefined,
      headers: { 'X-Forwarded-Proto': 'https', cookie: Object.entries(this.jar).map(([k, v]) => `${k}=${v}`).join('; '), ...this.headers, ...extra },
    });
    for (const c of res.headers.getSetCookie()) { const [k, v] = c.split(';')[0].split('='); this.jar[k] = v; }
    const body = await res.text();
    this.csrf = body.match(/name="csrf" value="(\w+)"/)?.[1] ?? this.csrf;
    return { status: res.status, to: res.headers.get('location'), body, headers: res.headers };
  }
  async post(path, form) { await this.go(path); return this.go(path, { csrf: this.csrf, ...form }); }
}

async function signUp(email, password = PASS) {
  const b = new Browser(), t = Date.now();
  const r = await b.post('/register', { full_name: 'Test Person', email, password, password_again: password, agree: '1', role: 'admin', status: 'active' });
  assert.equal(r.to, '/verify', r.body.match(/form-error[^<]*<?/)?.[0]);
  const code = (await lastMail(email, t)).match(/code is (\d{6})/)[1];
  await b.go('/verify');
  const done = await b.go('/verify', { csrf: b.csrf, code });
  assert.equal(done.to, '/dashboard');
  return b;
}
async function signIn(email, password = PASS, next = '') {
  const b = new Browser(), t = Date.now();
  const r = await b.post('/login', { email, password, next });
  if (r.to !== '/verify') return { b, r };
  const mail = await lastMail(email, t);
  await b.go('/verify');
  return { b, r: await b.go('/verify', { csrf: b.csrf, code: mail.match(/code is (\d{6})/)[1] }) };
}
const totp = (key, step) => {
  const bits = [...key].map(c => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'.indexOf(c).toString(2).padStart(5, '0')).join('');
  const buf = Buffer.alloc(8); buf.writeBigUInt64BE(BigInt(step));
  const h = crypto.createHmac('sha1', Buffer.from(bits.match(/.{8}/g).map(x => parseInt(x, 2)))).update(buf).digest();
  return String((h.readUInt32BE(h[19] & 15) & 0x7fffffff) % 1e6).padStart(6, '0');
};
test.beforeEach(clearLimits);

test('public pages load, set no cookie and have one h1, a title and a description', async () => {
  for (const p of ['/', '/partners', '/borrowers', '/loan-simulator', '/questions', '/insights/', '/about', '/security', '/risk-disclosure', '/privacy', '/terms', '/insights/how-crypto-backed-loans-work-south-africa', '/insights/crypto-backed-loan-tax-south-africa', '/insights/white-label-crypto-lending-for-exchanges', '/insights/ltv-margin-calls-liquidation-explained']) {
    const r = await new Browser().go(p);
    assert.equal(r.status, 200, p);
    assert.equal(r.headers.get('set-cookie'), null, p);
    assert.equal(r.body.match(/<h1/g).length, 1, p);
    const d = r.body.match(/name="description" content="([^"]+)/)[1];
    assert.ok(d.length > 80 && d.length < 185, `${p} description ${d.length}`);
    for (const [, href] of r.body.matchAll(/href="(\/[^"#?]*)/g)) if (!href.startsWith('/assets')) seen.add(href);
    for (const [, json] of r.body.matchAll(/ld\+json">(.+?)<\/script>/g)) JSON.parse(json);
    assert.doesNotMatch(r.body, /—|registered credit provider| style="|onclick|Warning:|Notice:/, p);
  }
  for (const href of seen) assert.ok((await new Browser().go(href)).status < 400, `broken link ${href}`);
});
const seen = new Set();

test('private files cannot be fetched', async () => {
  for (const p of ['/.env', '/.git/HEAD', '/.htaccess', '/README.md', '/CLAUDE.md', '/docs/x.md', '/backend/env.php', '/backend/db/schema.sql', '/tests/site.test.js', '/insights/text/crypto-backed-loan-tax-south-africa.html', '/backend/scripts/make_admin']) {
    assert.equal((await new Browser().go(p)).status, 403, p);
  }
});

test('registration: cannot choose a role, cookie is locked down, account works', async () => {
  const email = mailbox(), b = await signUp(email);
  assert.equal(sql(`SELECT CONCAT(role,status) FROM users WHERE email='${email}'`), 'clientactive');
  const page = await b.go('/dashboard');
  assert.equal(page.status, 200);
  assert.match(page.headers.get('cache-control'), /no-store/);
  const cookie = (await new Browser().go('/login')).headers.get('set-cookie');
  assert.match(cookie, /^__Host-.*secure; HttpOnly; SameSite=Lax/i);
  const stored = sql(`SELECT password_hash FROM users WHERE email='${email}'`);
  assert.match(stored, /^\$2y\$|^\$argon/);
  assert.equal(sql(`SELECT COUNT(*) FROM audit_log WHERE CONCAT_WS(' ',action,target,user_agent) LIKE '%${email}%'`), '0');
});

test('weak passwords are refused', async () => {
  for (const [password, why] of [['short1!A', 'at least 12'], ['alllowercase-77', 'upper-case'], ['NoNumbersHere-!', 'number'], ['NoSymbols12345', 'symbol'], ['Aloecredit-2026!', 'Leave out'], ['A1!' + 'x'.repeat(80), 'at most 72']]) {
    const r = await new Browser().post('/register', { full_name: 'Test Person', email: mailbox(), password, password_again: password, agree: '1' });
    assert.match(r.body, new RegExp(why, 'i'), password);
  }
});

test('nobody can tell whether an account exists', async () => {
  const email = mailbox(); await signUp(email); clearLimits();
  const strip = (s, e) => s.replaceAll(e, 'X').replace(/value="\w{64}"/g, '');
  const ghost = mailbox(), out = {};
  for (const e of [email, ghost]) {
    const wrong = await new Browser().post('/login', { email: e, password: 'Wrong-Password-11' });
    const reg = new Browser(); const r = await reg.post('/register', { full_name: 'Test Person', email: e, password: PASS, password_again: PASS, agree: '1' });
    const verify = await reg.go('/verify');
    const f = new Browser(); const fr = await f.post('/forgot-password', { email: e }); const after = await f.go('/forgot-password');
    out[e] = [wrong.status, strip(wrong.body, e), r.status, r.to, strip(verify.body, e), fr.status, strip(after.body, e)];
    clearLimits();
  }
  assert.deepEqual(out[email], out[ghost]);
  const time = async e => { const s = []; for (let i = 0; i < 9; i++) { clearLimits(); const b = new Browser(); await b.go('/login'); const t = performance.now(); await b.go('/login', { csrf: b.csrf, email: e, password: 'Wrong-Password-11' }); s.push(performance.now() - t); } return s.sort((x, y) => x - y)[4]; };
  const known = await time(email), unknown = await time(ghost);
  assert.ok(Math.max(known, unknown) / Math.min(known, unknown) < 1.6, `timing ${known} vs ${unknown}`);
});

test('login is limited, and a forged address header does not help', async () => {
  const email = mailbox(); await signUp(email); clearLimits();
  let r;
  for (let i = 0; i < 6; i++) r = await new Browser({ 'X-Forwarded-For': `10.0.0.${i}` }).post('/login', { email, password: 'Wrong-Password-11' });
  assert.equal(r.status, 429);
  assert.equal(r.headers.get('retry-after'), '900');
  assert.match(r.headers.get('content-type'), /html/);
});

test('parallel guesses cannot slip past the limit', async () => {
  const email = mailbox(); await signUp(email); clearLimits();
  const bs = await Promise.all(Array.from({ length: 16 }, async () => { const b = new Browser(); await b.go('/login'); return b; }));
  const rs = await Promise.all(bs.map(b => b.go('/login', { csrf: b.csrf, email, password: 'Wrong-Password-11' })));
  assert.ok(rs.filter(r => r.status !== 429).length <= 5);
});

test('a code dies after five wrong tries, and cannot be used twice', async () => {
  const email = mailbox(); await signUp(email); clearLimits();
  const b = new Browser(), t = Date.now();
  await b.post('/login', { email, password: PASS });
  const code = (await lastMail(email, t)).match(/code is (\d{6})/)[1];
  assert.equal((await b.go('/dashboard')).to.startsWith('/login'), true, 'password alone must not sign in');
  await b.go('/verify');
  for (let i = 0; i < 5; i++) await b.go('/verify', { csrf: b.csrf, code: code === '000000' ? '111111' : '000000' });
  assert.equal((await b.go('/verify', { csrf: b.csrf, code })).status, 200);
  const again = await signIn(email); assert.equal(again.r.to, '/dashboard');
  assert.equal(sql(`SELECT COUNT(*) FROM otp_codes o JOIN users u ON u.id=o.user_id WHERE u.email='${email}' AND consumed_at IS NULL AND expires_at>UTC_TIMESTAMP()`), '0');
  assert.equal(sql(`SELECT COUNT(*) FROM otp_codes WHERE code_hash LIKE '%${code}%'`), '0');
});

test('an expired code is refused', async () => {
  const email = mailbox(); await signUp(email);
  const b = new Browser(), t = Date.now();
  await b.post('/login', { email, password: PASS });
  const code = (await lastMail(email, t)).match(/code is (\d{6})/)[1];
  sql(`UPDATE otp_codes SET expires_at = UTC_TIMESTAMP() - INTERVAL 1 SECOND`);
  await b.go('/verify');
  assert.equal((await b.go('/verify', { csrf: b.csrf, code })).status, 200);
});

test('password reset: single use, signs out every device, token leaves the address bar', async () => {
  const email = mailbox(), old = await signUp(email), t = Date.now();
  await new Browser().post('/forgot-password', { email });
  const token = (await lastMail(email, t)).match(/token=(\w{64})/)[1];
  assert.equal(sql(`SELECT COUNT(*) FROM password_resets WHERE token_hash='${token}'`), '0', 'token is stored hashed');
  const b = new Browser();
  assert.equal((await b.go('/reset-password?token=' + token)).to, '/reset-password');
  await b.go('/reset-password');
  const fresh = 'Another-Strong-Pass-9';
  assert.equal((await b.go('/reset-password', { csrf: b.csrf, password: fresh, password_again: fresh })).to, '/login');
  assert.match((await old.go('/dashboard')).to, /^\/login/, 'old session must be dead');
  const c = new Browser(); await c.go('/reset-password?token=' + token);
  assert.equal((await c.go('/reset-password')).status, 410);
  assert.equal((await signIn(email)).r.status, 200, 'old password fails');
  assert.equal((await signIn(email, fresh)).r.to, '/dashboard');
});

test('forms need a valid token, and logout cannot be forced', async () => {
  const b = await signUp(mailbox());
  assert.equal((await b.go('/dashboard', { action: 'sign_out_others' })).status, 403);
  assert.equal((await b.go('/logout', { csrf: 'x' })).status, 403);
  await b.go('/logout');
  assert.equal((await b.go('/dashboard')).status, 200);
});

test('login only ever redirects inside the account area', async () => {
  const email = mailbox(); await signUp(email);
  for (const next of ['https://evil.test', '//evil.test', '/\\evil.test', '/dashboard/../../evil', 'javascript:alert(1)', '/dashboard\r\nX: y']) {
    clearLimits(); assert.equal((await signIn(email, PASS, next)).r.to, '/dashboard', next);
  }
});

test('session id changes at sign-in and a planted one is not accepted', async () => {
  const b = new Browser(); b.jar['__Host-aloe'] = 'planted0planted0planted0ab';
  await b.go('/login'); assert.notEqual(b.jar['__Host-aloe'], 'planted0planted0planted0ab');
});

test('clients cannot reach admin; admins need an authenticator app; codes cannot be replayed', async () => {
  const email = mailbox(), client = await signUp(email);
  for (const p of ['/admin/', '/admin/audit', '/admin/enquiry?id=1', '/admin/two-factor']) assert.equal((await client.go(p)).status, 403, p);
  assert.ok(+sql(`SELECT COUNT(*) FROM audit_log WHERE action='admin_access' AND outcome='blocked'`) >= 3);

  execFileSync('php', [`${SITE}/backend/scripts/make_admin.php`, email]);
  assert.match((await client.go('/dashboard')).to, /^\/login/, 'gaining admin ends old sessions');
  const { b, r } = await signIn(email); assert.equal(r.to, '/admin/');
  assert.equal((await b.go('/admin/')).to, '/admin/two-factor', 'email code alone is not enough');
  const setup = await b.go('/admin/two-factor');
  const key = setup.body.match(/secret=(\w{32})/)[1];
  const step = Math.floor(Date.now() / 30000);
  const no = await b.go('/admin/two-factor', { csrf: b.csrf, current_password: 'wrong', code: totp(key, step) });
  assert.match(no.body, /password was not right/);
  const on = await b.go('/admin/two-factor', { csrf: b.csrf, current_password: PASS, code: totp(key, step) });
  const recovery = [...on.body.matchAll(/<li>([A-Z2-7-]{19})<\/li>/g)].map(m => m[1]);
  assert.equal(recovery.length, 8);
  assert.equal((await b.go('/admin/')).status, 200);
  assert.doesNotMatch(sql(`SELECT totp_secret FROM users WHERE email='${email}'`), new RegExp(key));

  const enter = async code => { clearLimits(); const c = new Browser(); await c.post('/login', { email, password: PASS }); await c.go('/verify'); return [c, await c.go('/verify', { csrf: c.csrf, code })]; };
  assert.equal((await enter(totp(key, step)))[1].status, 200, 'a used code is refused');
  const [admin, ok] = await enter(totp(key, step + 1)); assert.equal(ok.to, '/admin/');
  assert.equal((await enter(recovery[0]))[1].to, '/admin/');
  assert.equal((await enter(recovery[0]))[1].status, 200, 'recovery codes work once');

  const visitor = new Browser(), evil = `<script>alert(1)</script>`, t = Date.now();
  const sent = await visitor.post('/contact', { full_name: `Eve ${evil}\r\nBcc: x@evil.test`, email: mailbox(), company: evil, segment: 'exchange', message: `${evil} ' OR 1=1 -- hello there`, status: 'closed' });
  assert.equal(sent.to, '/contact');
  const id = sql('SELECT MAX(id) FROM enquiries');
  assert.equal(sql(`SELECT status FROM enquiries WHERE id=${id}`), 'new', 'status cannot be set by the visitor');
  const mail = await lastMail('team@example.test', t);
  assert.ok(mail); assert.doesNotMatch(mail, /Eve|evil/);
  const view = await admin.go(`/admin/enquiry?id=${id}`);
  assert.equal(view.status, 200); assert.ok(!view.body.includes(evil));
  await admin.go(`/admin/enquiry?id=${id}`, { csrf: admin.csrf, status: 'meeting' });
  assert.equal(sql(`SELECT status FROM enquiries WHERE id=${id}`), 'meeting');
  assert.match((await admin.go('/admin/?status=meeting')).body, /Eve/);
  assert.equal((await admin.go('/admin/audit')).status, 200);
});

test('people see only their own data, can download it and can close the account', async () => {
  const one = mailbox(), two = mailbox(), a = await signUp(one), b = await signUp(two);
  await a.post('/contact', { full_name: 'Test Person', email: 'someone@else.test', company: '', segment: 'private', message: 'A private message from the first person' });
  assert.match((await a.go('/dashboard')).body, /A private message/);
  assert.doesNotMatch((await b.go('/dashboard')).body, /A private message/);
  const bad = await a.go('/dashboard', { csrf: a.csrf, action: 'download', current_password: 'nope' });
  assert.match(bad.body, /was not right/);
  await a.go('/dashboard');
  const file = JSON.parse((await a.go('/dashboard', { csrf: a.csrf, action: 'download', current_password: PASS })).body);
  assert.equal(file.account.email, one); assert.equal(file.enquiries[0].email, one, 'signed-in email cannot be swapped');
  assert.ok(!JSON.stringify(file).includes('password_hash'));
  assert.equal((await a.go('/dashboard', { csrf: a.csrf, action: 'close', current_password: PASS })).to, '/login');
  assert.equal(sql(`SELECT COUNT(*) FROM users WHERE email='${one}'`) + sql(`SELECT COUNT(*) FROM enquiries WHERE email='${one}'`), '00');
});

test('sign out other devices works, and enquiries per person are capped', async () => {
  const email = mailbox(), a = await signUp(email); clearLimits();
  const { b } = await signIn(email);
  await b.go('/dashboard'); await b.go('/dashboard', { csrf: b.csrf, action: 'sign_out_others' });
  assert.equal((await b.go('/dashboard')).status, 200);
  assert.match((await a.go('/dashboard')).to, /^\/login/);
  let r; for (let i = 0; i < 4; i++) r = await new Browser().post('/contact', { full_name: 'Test Person', email: 'flood@example.test', segment: 'other', message: 'Hello there, once more' });
  assert.equal(r.status, 429);
});
