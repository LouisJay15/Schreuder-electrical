/* Finds the approved answer for a question. No AI service, no network: it runs on the page. */
(function (root) {
  const STOP = new Set('a an the is are was be to of in on for and or do does did i you your we our it its this that me my can could would will with at by from as if so just please there have has get any some what who how when where which why happen happens tell give show want need use'.split(' '));
  // Words that appear all over the subject. On their own they say nothing about what is being asked.
  const COMMON = new Set(['loan', 'crypto', 'bitcoin', 'credit', 'aloe', 'rand', 'money', 'client', 'btc', 'lend', 'borrow']);

  const clean = s => ' ' + String(s).toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[’']/g, '').replace(/[^a-z0-9%]+/g, ' ').trim() + ' ';
  const stem = w => w.length < 5 ? w.replace(/([^s])s$/, '$1') : w.replace(/(ations?|ings?|ed|ies|es|s)$/, '').replace(/([a-z])\1$/, '$1').replace(/e$/, '');
  const words = s => clean(s).trim().split(' ').filter(Boolean);
  const stems = s => words(s).filter(w => !STOP.has(w)).map(stem);

  function hasPhrase(text, phrase) {
    return clean(text).includes(clean(phrase));
  }

  function score(topic, question, asked) {
    let total = 0;
    for (const key of topic.keys) {
      const parts = stems(key);
      if (hasPhrase(question, key)) {
        total += COMMON.has(clean(key).trim()) ? 0.5 : 2 + words(key).length;
      } else if (parts.length > 1 && parts.every(p => asked.has(p))) {
        total += parts.length * 1.2;
      } else if (parts.length === 1 && asked.has(parts[0]) && !COMMON.has(parts[0])) {
        total += 2;
      }
    }
    const own = stems(topic.q).filter(w => !COMMON.has(w));
    const shared = own.filter(w => asked.has(w)).length;
    return total + (own.length ? 2 * shared / own.length : 0);
  }

  function answer(guide, raw) {
    const question = String(raw).slice(0, 300);
    const text = clean(question).trim();
    const exact = guide.topics.find(t => clean(t.q).trim() === text);
    if (exact) return { kind: 'answer', topic: exact };
    for (const guard of guide.guards) {
      if (guard.test.some(phrase => hasPhrase(question, phrase))) return { kind: 'guard', topic: guard };
    }
    if (/^(hi|hello|hey|howzit|good (morning|afternoon|evening)|molo|sawubona|hallo)\b/.test(text) && text.split(' ').length <= 4) return { kind: 'hello', topic: guide.hello };
    if (/^(thanks|thank you|thank|dankie|enkosi|great|ok|okay|cool)\b/.test(text) && text.split(' ').length <= 4) return { kind: 'thanks', topic: guide.thanks };

    const asked = new Set(stems(question));
    const ranked = guide.topics.map(t => ({ t, s: score(t, question, asked) })).sort((a, b) => b.s - a.s);
    const [best] = ranked;
    if (best.s >= 3) return { kind: 'answer', topic: best.t };
    if (best.s >= 1.9) return { kind: 'near', topic: best.t };
    return { kind: 'fallback', topic: guide.fallback };
  }

  const api = { answer };
  if (typeof module === 'object') module.exports = api; else root.AloeGuide = api;
})(globalThis);
